<?php

declare(strict_types=1);

namespace BC\Tests\Unit\Provider;

use BC\Provider\TaglineProvider;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The taglines of the footer: the special days have their own ones.
 */
#[CoversClass(TaglineProvider::class)]
final class TaglineProviderTest extends TestCase {
    private const string COMMON = 'Hand-crafted with ❤️ and ☕. 2005 — {{year}}';

    private const string PROGRAMMERS_DAY = 'Happy 0x100th day of the year!';

    private const string FRIDAY_13 = 'No deployments today. Just in case.';

    /**
     * @return iterable<string, array{string, string, int}> date, one of the taglines, the number of the taglines
     */
    public static function specialDays(): iterable {
        yield 'New Year' => ['2027-01-01', 'Loading {{year}}...', 6];
        yield 'Valentine\'s Day' => ['2027-02-14', 'Love is in the &lt;body&gt;.', 5];
        yield 'leap day' => ['2028-02-29', 'This footer appears once every 1461 days. Usually.', 1];
        yield 'Pi Day' => ['2027-03-14', 'Love is irrational. So is π.', 4];
        yield 'World Backup Day' => ['2027-03-31', 'Have you backed up your memories today?', 4];
        yield 'April Fools\' Day' => ['2027-04-01', 'This site uses 100% valid HTML. Probably.', 4];
        yield 'Star Wars Day' => ['2027-05-04', 'May the source be with you.', 5];
        yield 'birthday of the site' => ['2027-08-02', 'Another year. Another rewrite. ❤️', 5];
        yield 'Programmers\' Day' => ['2027-09-13', self::PROGRAMMERS_DAY, 4];
        yield 'Programmers\' Day, leap year' => ['2028-09-12', self::PROGRAMMERS_DAY, 4];
        yield 'Programmers\' Day on Friday the 13th' => ['2030-09-13', self::PROGRAMMERS_DAY, 5];
        yield 'Friday the 13th on Programmers\' Day' => ['2030-09-13', self::FRIDAY_13, 5];
        yield 'Friday the 13th' => ['2027-08-13', self::FRIDAY_13, 1];
        yield 'Halloween' => ['2027-10-31', 'There are ghosts in the shell. 🧟', 5];
        yield 'birthday of Doom' => ['2027-12-10', 'Rip and tear. Until it compiles.', 5];
        yield 'New Year\'s Eve' => ['2027-12-31', 'Saving progress...', 4];
    }

    #[DataProvider('specialDays')]
    public function testSpecialDayHasOnlyItsOwnTaglines(string $date, string $tagline, int $count): void {
        $taglines = $this->getTaglines($date);

        self::assertContains($tagline, $taglines);
        self::assertNotContains(self::COMMON, $taglines);
        self::assertCount($count, $taglines);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function daysWithExtraTagline(): iterable {
        yield 'day 404' => ['2027-04-04', '404: Love not found. Just kidding. ❤️'];
        yield 'the secret of Fallout 2' => [
            '2027-08-11',
            'Still looking for <a href="/history#fallout-secret">that secret in Fallout 2</a>.'
        ];
    }

    #[DataProvider('daysWithExtraTagline')]
    public function testExtraTaglineIsAddedToTheCommonOnes(string $date, string $tagline): void {
        self::assertSame(
            [...$this->getTaglines('2027-06-15'), $tagline],
            $this->getTaglines($date)
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function ordinaryDays(): iterable {
        yield 'just a day' => ['2027-06-15'];
        yield 'the 13th, not Friday' => ['2027-07-13'];
        yield 'Friday, not the 13th' => ['2027-08-20'];
        yield 'September 12th, not a leap year' => ['2027-09-12'];
        yield 'September 13th, a leap year' => ['2028-09-13'];
    }

    #[DataProvider('ordinaryDays')]
    public function testOrdinaryDay(string $date): void {
        $taglines = $this->getTaglines($date);

        self::assertContains(self::COMMON, $taglines);
        self::assertCount(7, $taglines);
    }

    /**
     * @return list<string>
     */
    private function getTaglines(string $date): array {
        return new TaglineProvider()->getTaglines(new DateTimeImmutable($date));
    }
}
