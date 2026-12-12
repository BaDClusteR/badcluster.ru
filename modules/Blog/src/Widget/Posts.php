<?php

declare(strict_types=1);

namespace BC\Modules\Blog\Widget;

use BC\Core\Helper\MixedValue;
use BC\Core\Trait\AuthTrait;
use BC\Core\Trait\DateConverterTrait;
use BC\Core\Trait\WebsiteSettingsTrait;
use BC\Modules\Blog\Model\Post;
use BC\Modules\Blog\Model\Tag;
use BC\Modules\Blog\Provider\IPostsProvider;
use BC\Widget\AWidget;
use BC\Widget\Common\Picture;
use DateTime;
use Runway\Exception\Exception;
use Runway\Singleton\Container;

class Posts extends AWidget {
    use AuthTrait;
    use DateConverterTrait;
    use WebsiteSettingsTrait;

    /**
     * @return iterable<Post>
     */
    protected function getPosts(): iterable {
        $posts = $this->getPostsProvider()->getPosts(
            $this->getCurrentTagSlug(),
            $this->getPage(),
            !$this->getAuth()->isAuthenticated()
        );

        if ($posts) {
            yield from $posts;
        }
    }

    protected function getTemplatePath(): string {
        return 'modules/Blog/posts.phtml';
    }

    protected function getDateValue(?DateTime $date): string {
        return $date
            ? $this->getDateConverter()->toIsoFormat($date)
            : '';
    }

    protected function getHumanReadableDate(?DateTime $date): string {
        return $date
            ? $this->getDateConverter()->toShortForm($date)
            : '';
    }

    protected function renderMiniature(Post $post): string {
        if ($miniature = $post->getCover()) {
            return new Picture([
                'image'        => $miniature,
                'pictureClass' => 'post__miniature',
                'lazyLoad'     => true,
                'retina'       => false,
                'breakpoints'  => [
                    -1 => 200,
                ],
            ])->render();
        }

        return '';
    }

    protected function getPage(): int {
        return max(1, MixedValue::toInt($this->context['pageNum'] ?? 1));
    }

    protected function getCurrentTagSlug(): string {
        return MixedValue::toString($this->context['tag'] ?? '');
    }

    protected function getPages(): int {
        $showBy = $this->getPostsProvider()->getShowBy();

        return $showBy === 0
            ? 1
            : max(1, (int) ceil(MixedValue::toInt($this->context['total'] ?? 0) / $showBy));
    }

    protected function getFirstPageUrl(): string {
        $tag = $this->getCurrentTagSlug();
        $postfix = $tag
            ? "/tag/$tag"
            : '';

        return sprintf(
            '%s/blog%s',
            $this->getWebsiteSettings()->getWebRoot(),
            $postfix
        );
    }

    private function getPostsProvider(): IPostsProvider {
        return Container::getInstance()->getService(IPostsProvider::class);
    }

    /**
     * @return Tag[]
     */
    protected function getAllTags(): array {
        try {
            return Tag::find([], ['id', 'ASC']);
        } catch (Exception) {
            return [];
        }
    }
}
