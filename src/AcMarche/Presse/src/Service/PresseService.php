<?php
/**
 * This file is part of presse application.
 *
 * @author jfsenechal <jfsenechal@gmail.com>
 * @date 14/10/19
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace AcMarche\Presse\Service;

use AcMarche\Presse\Entity\Article;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;

class PresseService
{
    public function __construct(
        private readonly RouterInterface $router,
    ) {}

    public static function getRoles(): array
    {
        return ['ROLE_PRESSE', 'ROLE_PRESSE_ADMIN'];
    }

    /**
     * @param array|Article[] $articles
     * @return array
     */
    public function serializeArticles(array $articles): array
    {
        $data = [];
        foreach ($articles as $article) {
            $data[] = [
                'id' => $article->getId(),
                'dateArticle' => $article->dateArticle->format('Y-m-d'),
                'title' => $article->nom,
                'link' => $this->router->generate(
                    'article_show',
                    ['id' => $article->getId()],
                    UrlGeneratorInterface::ABSOLUTE_URL,
                ),
                'image' => $this->baseUrl().'/files/'.$article->getAlbum()->getDirectoryName(
                    ).DIRECTORY_SEPARATOR.$article->fileName,
            ];
        }

        return $data;
    }

    /**
     * Base URL (scheme + host + optional port + base path) derived from the
     * router context, which is populated from `default_uri` when there is no
     * active request (e.g. CLI, messenger workers).
     */
    private function baseUrl(): string
    {
        $context = $this->router->getContext();
        $port = match ($context->getScheme()) {
            'http' => 80 === $context->getHttpPort() ? '' : ':'.$context->getHttpPort(),
            'https' => 443 === $context->getHttpsPort() ? '' : ':'.$context->getHttpsPort(),
            default => '',
        };

        return rtrim($context->getScheme().'://'.$context->getHost().$port.$context->getBaseUrl(), '/');
    }
}
