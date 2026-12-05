<?php

declare(strict_types=1);

namespace BC\Modules\Backup\Command;

use BC\Core\Converter\IDateConverter;
use BC\Modules\Backup\Event\BackupFailedEnvelope;
use BC\Modules\Backup\Service\BackupService;
use DateTimeImmutable;
use Runway\Console\Command\ACommand;
use Runway\Console\Input\IInput;
use Runway\Console\Output\IOutput;
use Runway\Console\Parameter\Enum\ParameterModeEnum;
use Runway\Event\IEventDispatcher;
use Runway\Logger\ILogger;

/**
 * Reports a failed backup that was made outside the site (by a systemd timer, by another
 * service of the server) through the same channels as a failure of the site's own backup:
 * an error in the log, so it gets into the journal of the admin area, and the "backup.failed"
 * event, so the alert is sent (Slack, see the Secret module). E.g. from a systemd OnFailure= unit:
 *
 *   php console backup:report-failure --source="Trilium Notes" --reason="S3: HTTP 403: AccessDenied"
 *
 * The values are options, not arguments: a reason is an arbitrary text of another program,
 * and one that starts with a dash must not be taken for an option.
 */
class BackupReportFailureCommand extends ACommand {
    private const string UNKNOWN_REASON = 'Unknown error';

    public function __construct(
        private readonly IEventDispatcher $eventDispatcher,
        private readonly ILogger $logger,
        private readonly IDateConverter $dateConverter,
    ) {
    }

    public function getName(): string {
        return 'backup:report-failure';
    }

    public function getDescription(): string {
        return 'Report a failed backup made outside the site: log the error and send the alert';
    }

    protected function configure(): void {
        $this->addOption(
            name: 'source',
            mode: ParameterModeEnum::VALUE_REQUIRED,
            description: 'What was being backed up, e.g. "Trilium Notes" (required)'
        )->addOption(
            name: 'reason',
            mode: ParameterModeEnum::VALUE_REQUIRED,
            description: 'Why the backup failed',
            default: self::UNKNOWN_REASON
        )->addOption(
            name: 'archive',
            mode: ParameterModeEnum::VALUE_REQUIRED,
            description: 'The name of the archive, if the backup got as far as naming it',
            default: ''
        );
    }

    protected function execute(IInput $input, IOutput $output): int {
        $source = trim($input->getOption('source') ?? '');

        if ($source === '') {
            $output->error('The --source option is required: what was being backed up.');

            return 1;
        }

        $reason = trim($input->getOption('reason') ?? '');
        $message = $source . ': ' . ($reason !== '' ? $reason : self::UNKNOWN_REASON);

        // Like BackupService: the ERROR also shows up in the dashboard's "needs attention" widget.
        $this->logger->error('[Backup] External backup failed — ' . $message);

        $this->eventDispatcher->dispatch(
            BackupService::EVENT_FAILED,
            new BackupFailedEnvelope(
                reason: $message,
                // The site's timezone, like the timestamps of the site's own backup.
                failedAt: DateTimeImmutable::createFromMutable($this->dateConverter->toDateTime(time())),
                archiveName: trim($input->getOption('archive') ?? ''),
            )
        );

        $output->success('The failure is reported.');

        return 0;
    }
}
