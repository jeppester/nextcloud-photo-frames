<?php

declare(strict_types=1);

/**
 * Dev seed: creates a photo frame for the given user that shows the given album.
 *
 * Usage (as www-data): php seed-frame.php <user> <album name> <frame name>
 */

use OCA\PhotoFrames\Db\FrameMapper;
use OCA\PhotoFrames\Db\RotationUnit;
use OCA\PhotoFrames\Db\SelectionMethod;
use OCA\PhotoFrames\Db\SourceMixing;
use OCA\PhotoFrames\Db\Source;
use OCA\PhotoFrames\Db\SourceMapper;
use OCA\PhotoFrames\Source\Album\AlbumMapper;
use OCP\App\IAppManager;
use OCP\Server;

[, $userId, $albumName, $frameName] = $argv + [null, null, null, null];
if ($userId === null || $albumName === null || $frameName === null) {
  fwrite(STDERR, "Usage: php seed-frame.php <user> <album name> <frame name>\n");
  exit(1);
}

require_once (getenv('WEBROOT') ?: '/var/www/html') . '/lib/base.php';

Server::get(IAppManager::class)->loadApp('photo_frames');
$frameMapper = Server::get(FrameMapper::class);
$sourceMapper = Server::get(SourceMapper::class);

$albumId = null;
foreach (Server::get(AlbumMapper::class)->getForUser($userId) as $album) {
  if ($album->getTitle() === $albumName) {
    $albumId = $album->getId();
  }
}
if ($albumId === null) {
  fwrite(STDERR, "Album \"$albumName\" not found for user $userId\n");
  exit(1);
}

$frame = $frameMapper->createFrame(
  $frameName,
  $userId,
  SourceMixing::Pool,
  SelectionMethod::Latest,
  false,
  RotationUnit::Minute,
  6,
  '00:00', // all day, so the frame is never off while developing
  '00:00',
  true,
  false,
  false,
  'smart-fit',
  'aura',
  '#000000',
  '',
);

$source = new Source();
$source->setAlbumId($albumId);
$source->setPosition(0);
$sourceMapper->upsertFrameSources($frame->getId(), [$source]);

echo "Created frame \"$frameName\" (id {$frame->getId()}) showing album \"$albumName\"\n";
