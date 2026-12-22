<?php

declare(strict_types=1);

namespace BC\Widget\Common\Footer;

use BC\Core\Asset\DTO\AssetDTO;
use BC\Core\Trait\WebsiteSettingsTrait;
use BC\Provider\ITaglineProvider;
use BC\Widget\Attribute\WidgetList;
use BC\Widget\AWidget;
use BC\Widget\IAssetProvider;
use DateTimeImmutable;
use Runway\Singleton\Container;

#[WidgetList('footer')]
class Tagline extends AWidget implements IAssetProvider {
    use WebsiteSettingsTrait;

    /** Год рождения сайта */
    private const int BIRTH_YEAR = 2005;

    protected function getTemplatePath(): string {
        return 'common/footer/tagline.phtml';
    }

    protected function getTagline(): string {
        $date = new DateTimeImmutable();
        $taglines = $this->getTaglineProvider()->getTaglines($date);
        $year = (int) $date->format('Y');

        return str_replace(
            ['{{email}}', '{{year}}', '{{age}}'],
            [
                $this->getWebsiteSettings()->getAdminContacts()->email,
                (string) $year,
                (string) ($year - self::BIRTH_YEAR)
            ],
            $taglines[array_rand($taglines)]
        );
    }

    private function getTaglineProvider(): ITaglineProvider {
        return Container::getInstance()->getService(ITaglineProvider::class);
    }

    public static function getAssets(): array {
        return [
            new AssetDTO(
                'footer',
                'css/footer/tagline.css'
            )
        ];
    }
}
