<?php

declare(strict_types=1);

namespace BC\Tests\Unit\Modules\Backup\Command;

use BC\Modules\Backup\Command\BackupReportFailureCommand;
use BC\Modules\Backup\Event\BackupFailedEnvelope;
use BC\Tests\Fixture\Backup\BufferedOutput;
use BC\Tests\Fixture\Backup\FixedDateConverter;
use BC\Tests\Support\EventDispatcherSpy;
use BC\Tests\Support\LoggerSpy;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Runway\Console\Input\Input;
use Runway\Console\Parameter\Enum\ParameterModeEnum;
use Runway\Console\Parameter\Enum\ParameterTypeEnum;

/**
 * backup:report-failure: the failure of an external backup goes to the log and to the "backup.failed" event.
 */
#[CoversClass(BackupReportFailureCommand::class)]
final class BackupReportFailureCommandTest extends TestCase {
    private LoggerSpy $logger;

    private EventDispatcherSpy $dispatcher;

    private BackupReportFailureCommand $command;

    protected function setUp(): void {
        $this->logger = new LoggerSpy();
        $this->dispatcher = new EventDispatcherSpy();
        $this->command = new BackupReportFailureCommand(
            $this->dispatcher,
            $this->logger,
            new FixedDateConverter('2026-12-05 03:31:07')
        );
    }

    public function testDefinition(): void {
        self::assertSame('backup:report-failure', $this->command->getName());
        self::assertSame(
            'Report a failed backup made outside the site: log the error and send the alert',
            $this->command->getDescription()
        );

        $parameters = $this->command->getParameters();
        self::assertSame(['source', 'reason', 'archive'], array_map(static fn($parameter) => $parameter->getName(), $parameters));
        self::assertSame([null, 'Unknown error', ''], array_map(static fn($parameter) => $parameter->getDefault(), $parameters));

        foreach ($parameters as $parameter) {
            self::assertSame(ParameterTypeEnum::OPTION, $parameter->getType());
            self::assertSame(ParameterModeEnum::VALUE_REQUIRED, $parameter->getMode());
            self::assertNotSame('', $parameter->getDescription());
        }
    }

    public function testReport(): void {
        $output = new BufferedOutput();

        self::assertSame(0, $this->command->run(
            new Input(options: [
                'source'  => ' Trilium Notes ',
                'reason'  => " S3: PUT daily/a.db.gz — HTTP 403: AccessDenied\n",
                'archive' => ' trilium-20261205-033107.db.gz ',
            ]),
            $output
        ));

        self::assertSame(['success: The failure is reported.'], $output->lines);
        self::assertSame(
            [[
                'level'   => 'error',
                'message' => '[Backup] External backup failed — Trilium Notes: S3: PUT daily/a.db.gz — HTTP 403: AccessDenied',
                'context' => [],
            ]],
            $this->logger->records
        );

        self::assertCount(1, $this->dispatcher->events);
        self::assertSame('backup.failed', $this->dispatcher->events[0]['name']);

        $envelope = $this->dispatcher->events[0]['envelope'];
        self::assertInstanceOf(BackupFailedEnvelope::class, $envelope);
        self::assertSame('Trilium Notes: S3: PUT daily/a.db.gz — HTTP 403: AccessDenied', $envelope->reason);
        self::assertSame('2026-12-05 03:31:07', $envelope->failedAt->format('Y-m-d H:i:s'));
        self::assertSame('trilium-20261205-033107.db.gz', $envelope->archiveName);
    }

    /**
     * @return iterable<string, array{array<string, string|null>}>
     */
    public static function provideNoReason(): iterable {
        yield 'not given' => [['source' => 'Trilium Notes']];
        yield 'null' => [['source' => 'Trilium Notes', 'reason' => null, 'archive' => null]];
        yield 'blank' => [['source' => 'Trilium Notes', 'reason' => " \n", 'archive' => ' ']];
    }

    /**
     * @param array<string, string|null> $options
     */
    #[DataProvider('provideNoReason')]
    public function testNoReason(array $options): void {
        self::assertSame(0, $this->command->run(new Input(options: $options), new BufferedOutput()));

        self::assertSame(
            ['[Backup] External backup failed — Trilium Notes: Unknown error'],
            $this->logger->getMessages('error')
        );

        $envelope = $this->dispatcher->events[0]['envelope'];
        self::assertInstanceOf(BackupFailedEnvelope::class, $envelope);
        self::assertSame('Trilium Notes: Unknown error', $envelope->reason);
        self::assertSame('', $envelope->archiveName);
    }

    /**
     * @return iterable<string, array{array<string, string|null>}>
     */
    public static function provideNoSource(): iterable {
        yield 'not given' => [['reason' => 'disk is full']];
        yield 'null' => [['source' => null, 'reason' => 'disk is full']];
        yield 'blank' => [['source' => " \t", 'reason' => 'disk is full']];
    }

    /**
     * @param array<string, string|null> $options
     */
    #[DataProvider('provideNoSource')]
    public function testNoSource(array $options): void {
        $output = new BufferedOutput();

        self::assertSame(1, $this->command->run(new Input(options: $options), $output));

        self::assertSame(['error: The --source option is required: what was being backed up.'], $output->lines);
        self::assertSame([], $this->logger->records, 'Nothing is reported without a source.');
        self::assertSame([], $this->dispatcher->events);
    }
}
