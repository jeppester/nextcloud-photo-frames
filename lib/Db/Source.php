<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Db;

use OCP\AppFramework\Db\Entity;

/**
 * @method int getFrameId()
 * @method void setFrameId(int $frameId)
 * @method int getAlbumId()
 * @method void setAlbumId(int $albumId)
 * @method int getPosition()
 * @method void setPosition(int $position)
 */
class Source extends Entity
{
  /** @var int */
  protected $frameId;

  /** @var int */
  protected $albumId;

  /** @var int */
  protected $position;

  public function __construct()
  {
    $this->addType('frameId', 'integer');
    $this->addType('albumId', 'integer');
    $this->addType('position', 'integer');
  }
}
