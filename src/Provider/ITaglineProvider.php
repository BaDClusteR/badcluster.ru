<?php

declare(strict_types=1);

namespace BC\Provider;

use DateTimeInterface;

interface ITaglineProvider {
    /**
     * The taglines of the footer for the date: one of them is shown.
     *
     * HTML with the placeholders: {{email}}, {{year}} (the current one), {{age}} (how old the site is this year).
     *
     * @return non-empty-list<string>
     */
    public function getTaglines(DateTimeInterface $date): array;
}
