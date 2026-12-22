<?php

declare(strict_types=1);

namespace BC\Provider;

use DateTimeInterface;

/**
 * В особенные дни слоганы свои, в остальные — обычные.
 */
class TaglineProvider implements ITaglineProvider {
    private const array COMMON = [
        'From <a href="mailto:{{email}}">BaD ClusteR</a> with ❤️. 2005 — {{year}}',
        'Hand-crafted with ❤️ and ☕. 2005 — {{year}}',
        'Coded with soul. Broken by tests. 2005 — {{year}}',
        '&lt;/&gt; with ❤️ by <a href="mailto:{{email}}">BaD ClusteR</a>. 2005 — {{year}}',
        'Coded with ❤️, compiled with zero warnings. 2005 — {{year}}',
        'Made with ❤️ (and some swearing). 2005 — {{year}}',
        'Powered by coffee, curiosity and undefined behavior. 2005 — {{year}}'
    ];

    /** Показываются вместо обычных: "месяц-день" => слоганы */
    private const array SPECIAL = [
        // Новый год
        '01-01' => [
            'Welcome to the next level!',
            'Year successfully updated.',
            'New year. Same bugs. ❤️',
            'Loading {{year}}...',
            'Achievement unlocked: Survived another year.',
            'git checkout -b {{year}}'
        ],
        // День святого Валентина
        '02-14' => [
            'Made with ❤️. A little more than usual. 2005 — {{year}}',
            'Love is in the &lt;body&gt;.',
            'git commit -m "❤️"',
            'You had me at Hello, World!',
            'Roses are red. Links are green. ❤️'
        ],
        // 1461 день — это четыре года вместе с високосным
        '02-29' => [
            'This footer appears once every 1461 days. Usually.'
        ],
        // День числа Пи
        '03-14' => [
            'Made with 3.141592653589793 units of love. 2005 — {{year}}',
            'Made with irrational amounts of love. ❤️',
            'Love is irrational. So is π.',
            'Happy π Day! Have a byte.'
        ],
        // World Backup Day
        '03-31' => [
            'Made with ❤️. Backed up twice. 2005 — {{year}}',
            "Don't forget to save your progress. ❤️",
            'Made with love. Restored from love.bak. 2005 — {{year}}',
            'Have you backed up your memories today?'
        ],
        // День дурака
        '04-01' => [
            'Made entirely without bugs. 2005 — {{year}}',
            'No developers were harmed in the making of this website.',
            'Powered by blockchain, AI and quantum computing. 2005 — {{year}}',
            'This site uses 100% valid HTML. Probably.'
        ],
        // День «Звёздных войн»
        '05-04' => [
            'May the source be with you.',
            'Made with ❤️ in a galaxy far, far away. 2005 — {{year}}',
            "These aren't the bugs you're looking for.",
            'The source is strong with this one.',
            'Do. Or do not. There is no try/catch.'
        ],
        // День рождения сайта
        '08-02' => [
            'Still under construction since 2005. ❤️',
            'Born on narod.ru. <a href="/history">Raised with love</a>. ❤️',
            'Another year. Another rewrite. ❤️',
            '<a href="/history">{{age}} years</a> of fixing things that worked. ❤️',
            'Happy birthday to this little corner of the Internet!'
        ],
        // Хэллоуин
        '10-31' => [
            'Made with ❤️ and a few dead processes. 2005 — {{year}}',
            'There are ghosts in the shell. 🧟',
            'Powered by legacy code and restless spirits. 🧟',
            'Some bugs come back from the dead. 🧟',
            'Dead code is never truly dead. 🧟'
        ],
        // День рождения Doom
        '12-10' => [
            'Made with ❤️ on Phobos. 2005 — {{year}}',
            'Knee-deep in the source code. 2005 — {{year}}',
            'Rip and tear. Until it compiles.',
            "E1M1. You can hear it, can't you?",
            'Made with ❤️. No demons were spared. 2005 — {{year}}'
        ],
        // Канун Нового года
        '12-31' => [
            'Saving progress...',
            'git commit -m "{{year}}" ❤️',
            "Closing this year's issues. Mostly.",
            'Preparing to load the next level...'
        ]
    ];

    /** Показываются наравне с обычными: "месяц-день" => слоганы */
    private const array EXTRA = [
        // День 404
        '04-04' => [
            '404: Love not found. Just kidding. ❤️'
        ],
        '08-11' => [
            'Still looking for <a href="/history#fallout-secret">that secret in Fallout 2</a>.'
        ]
    ];

    /** День программиста, 256-й день года: 13 сентября, а в високосный год — 12-е */
    private const array PROGRAMMERS_DAY = [
        'Made with 0xFF units of love. ❤️',
        'Happy 0x100th day of the year!',
        'There are 10 types of people. I love both. ❤️',
        'Today is day 255. If you know, you know.'
    ];

    private const array FRIDAY_13 = [
        'No deployments today. Just in case.'
    ];

    public function getTaglines(DateTimeInterface $date): array {
        $day = $date->format('m-d');

        // День программиста может выпасть на пятницу, 13-е: тогда показываем и то, и другое
        $special = [
            ...(self::SPECIAL[$day] ?? []),
            // Дни года PHP считает с нуля
            ...($date->format('z') === '255' ? self::PROGRAMMERS_DAY : []),
            ...($date->format('N-d') === '5-13' ? self::FRIDAY_13 : [])
        ];

        return $special ?: [
            ...self::COMMON,
            ...(self::EXTRA[$day] ?? [])
        ];
    }
}
