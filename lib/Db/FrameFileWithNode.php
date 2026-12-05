<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Db;

use OCP\Files\Node;

/**
 * A frame file whose file node has been resolved, i.e. one that can be displayed
 */
class FrameFileWithNode extends FrameFile
{
  public Node $node;

  public function __construct(FrameFile $frameFile, Node $node)
  {
    parent::__construct(
      $frameFile->fileId,
      $frameFile->userUid,
      $frameFile->mimeType,
      $frameFile->addedAtTimestamp,
      $frameFile->capturedAtTimestamp,
      $frameFile->place,
    );
    $this->node = $node;
  }

  public function getNode(): Node
  {
    return $this->node;
  }
}
