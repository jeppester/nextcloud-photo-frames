<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Service;

use OCP\IURLGenerator;
use OCA\PhotoFrames\Db\Frame;
use OCA\PhotoFrames\Source\Album\AlbumSource;
use OCA\PhotoFrames\Source\FrameSource;

/**
 * Shapes frames into the data the frontend components read (FrameItem, FrameFields).
 */
class FramePresenterService
{
  private IURLGenerator $urlGenerator;

  public function __construct(
    IURLGenerator $urlGenerator,
  ) {
    $this->urlGenerator = $urlGenerator;
  }

  /**
   * @param FrameSource[] $sources
   */
  public function presentFrame(Frame $frame, array $sources = []): array
  {
    $data = (array) $frame;
    $data['sources'] = array_map(fn(FrameSource $source) => $this->presentSource($source), $sources);
    $data['urls'] = [
      'show' => $this->urlGenerator->linkToRoute('photo_frames.page.photoframe', ['shareToken' => $frame->getShareToken()]),
      'edit' => $this->urlGenerator->linkToRoute('photo_frames.page.edit', ['id' => $frame->getId()]),
      'update' => $this->urlGenerator->linkToRoute('photo_frames.page.update', ['id' => $frame->getId()]),
      'destroy' => $this->urlGenerator->linkToRoute('photo_frames.page.destroy', ['id' => $frame->getId()]),
    ];
    return $data;
  }

  /**
   * Read by FrameFields and FrameItem. FrameFields uses albumId to leave albums that are
   * already used out of the picker.
   *
   * @return array<string, mixed>
   */
  public function presentSource(FrameSource $source): array
  {
    $kindFields = match (true) {
      $source instanceof AlbumSource => ['albumId' => $source->getAlbumId()],
      default => [],
    };

    return array_merge(
      ['id' => $source->getId()],
      $kindFields,
      ['label' => $source->getLabel(), 'available' => $source->isAvailable()],
    );
  }
}
