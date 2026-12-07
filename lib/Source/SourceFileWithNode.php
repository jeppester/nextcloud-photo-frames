<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Source;

use OCP\Files\Node;

/**
 * A source file whose file node has been resolved, i.e. one that can be displayed
 */
class SourceFileWithNode extends SourceFile
{
  public Node $node;

  public function __construct(SourceFile $sourceFile, Node $node)
  {
    parent::__construct(
      $sourceFile->sourceId,
      $sourceFile->fileId,
      $sourceFile->userUid,
      $sourceFile->mimeType,
      $sourceFile->addedAtTimestamp,
      $sourceFile->capturedAtTimestamp,
      $sourceFile->place,
    );
    $this->node = $node;
  }

  public function getNode(): Node
  {
    return $this->node;
  }
}
