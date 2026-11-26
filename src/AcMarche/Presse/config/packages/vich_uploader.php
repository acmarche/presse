<?php

use AcMarche\Presse\Service\AlbumDirectoryNamer;
use AcMarche\Presse\Service\ArticleDirectoryNamer;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Vich\UploaderBundle\Naming\SmartUniqueNamer;
use Vich\UploaderBundle\Naming\UniqidNamer;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->extension('vich_uploader', [
        'db_driver' => 'orm',
        'mappings' => [
            'article_file' => [
                'uri_prefix' => '/files',
                'upload_destination' => '%kernel.project_dir%/public/files',
                'namer' => ['service' => UniqidNamer::class],
                'directory_namer' => ArticleDirectoryNamer::class,
            ],
            'album_image' => [
                'uri_prefix' => '/albums',
                'upload_destination' => '%kernel.project_dir%/public/files',
                'namer' => SmartUniqueNamer::class,
                'directory_namer' => AlbumDirectoryNamer::class,
            ],
            'message_attachment' => [
                'uri_prefix' => '/messages',
                'upload_destination' => '%kernel.project_dir%/public/files/messages',
                'namer' => SmartUniqueNamer::class,
            ],
        ],
    ]);
};
