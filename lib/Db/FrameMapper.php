<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Db;

use DateTime;
use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IConfig;
use OCP\IDBConnection;
use OCP\Security\ISecureRandom;

class FrameMapper extends QBMapper
{
  private ISecureRandom $random;
  private IDBConnection $connection;
  private IConfig $config;

  public function __construct(IDBConnection $db, ISecureRandom $random, IDBConnection $connection, IConfig $config)
  {
    parent::__construct($db, 'photo_frames_frames', Frame::class);
    $this->random = $random;
    $this->connection = $connection;
    $this->config = $config;
  }

  public function getAllByUser(string $userId)
  {
    $qb = $this->db->getQueryBuilder();

    $qb->select('*')
      ->from($this->getTableName())
      ->where(
        $qb->expr()->eq('user_uid', $qb->createNamedParameter($userId, IQueryBuilder::PARAM_STR))
      );

    return $this->findEntities($qb);
  }

  public function getByUserIdAndFrameId(string $userId, int $frameId)
  {
    $qb = $this->db->getQueryBuilder();

    $qb->select(['*'])
      ->from($this->getTableName())
      ->where(
        $qb->expr()->andx(
          $qb->expr()->eq('id', $qb->createNamedParameter($frameId, IQueryBuilder::PARAM_STR)),
          $qb->expr()->eq('user_uid', $qb->createNamedParameter($userId, IQueryBuilder::PARAM_STR))
        ),
      );

    return $this->findEntity($qb);
  }

  /**
   * @param string $shareToken
   * @return Frame
   */
  public function getByShareToken(string $shareToken): ?Frame
  {
    $qb = $this->db->getQueryBuilder();

    $qb->select('*')
      ->from($this->getTableName(), 'f')
      ->where(
        $qb->expr()->eq('share_token', $qb->createNamedParameter($shareToken, IQueryBuilder::PARAM_STR))
      );

    $frame = $this->findEntity($qb);

    if (!$frame) {
      return null;
    }

    $timezone = date_default_timezone_get();
    $timezone = $this->config->getUserValue($frame->getUserUid(), 'core', 'timezone', $timezone);
    $frame->setTimezone(new \DateTimeZone($timezone));

    return $frame;
  }

  public function createFrame(string $name, string $userUid, SourceMixing $sourceMixing, SelectionMethod $selectionMethod, bool $favorNewAdditions, RotationUnit $rotationUnit, int $rotationsPerUnit, string $startDayAt, string $endDayAt, bool $showPhotoTimestamp, bool $showPhotoPlace, bool $showClock, string $photoSize, string $backgroundType, string $backgroundColor, string $javascript): Frame
  {
    $frame = new Frame();
    $frame->setName($name);
    $frame->setUserUid($userUid);
    $frame->setSourceMixing($sourceMixing->value);
    $frame->setSelectionMethod($selectionMethod->value);
    $frame->setFavorNewAdditions($favorNewAdditions);
    $frame->setRotationUnit($rotationUnit->value);
    $frame->setRotationsPerUnit($rotationsPerUnit);
    $frame->setStartDayAt($startDayAt);
    $frame->setEndDayAt($endDayAt);
    $frame->setShowPhotoTimestamp($showPhotoTimestamp);
    $frame->setShowPhotoPlace($showPhotoPlace);
    $frame->setShowClock($showClock);
    $frame->setBackgroundType($backgroundType);
    $frame->setBackgroundColor($backgroundColor);
    $frame->setPhotoSize($photoSize);
    $frame->setJavascript($javascript);
    $frame->setShareToken($this->random->generate(64, ISecureRandom::CHAR_ALPHANUMERIC));

    $timestamp = new DateTime();
    $frame->setCreatedAt($timestamp);

    return $this->insert($frame);
  }

  public function updateFrame(Frame $frame, string $name, string $userUid, SourceMixing $sourceMixing, SelectionMethod $selectionMethod, bool $favorNewAdditions, RotationUnit $rotationUnit, int $rotationsPerUnit, string $startDayAt, string $endDayAt, bool $showPhotoTimestamp, bool $showPhotoPlace, bool $showClock, string $photoSize, string $backgroundType, string $backgroundColor, string $javascript): Frame
  {
    $frame->setName($name);
    $frame->setUserUid($userUid);
    $frame->setSourceMixing($sourceMixing->value);
    $frame->setSelectionMethod($selectionMethod->value);
    $frame->setFavorNewAdditions($favorNewAdditions);
    $frame->setRotationUnit($rotationUnit->value);
    $frame->setRotationsPerUnit($rotationsPerUnit);
    $frame->setStartDayAt($startDayAt);
    $frame->setEndDayAt($endDayAt);
    $frame->setShowPhotoTimestamp($showPhotoTimestamp);
    $frame->setShowPhotoPlace($showPhotoPlace);
    $frame->setShowClock($showClock);
    $frame->setBackgroundType($backgroundType);
    $frame->setBackgroundColor($backgroundColor);
    $frame->setPhotoSize($photoSize);
    $frame->setJavascript($javascript);

    return $this->update($frame);
  }

  public function destroyFrame($frame)
  {
    $this->connection->beginTransaction();
    $frameId = $frame->getId();

    $query = $this->connection->getQueryBuilder();
    $query->delete('photo_frames_entries')
      ->where($query->expr()->eq('frame_id', $query->createNamedParameter($frameId, IQueryBuilder::PARAM_INT)))
      ->executeStatement();

    $query = $this->connection->getQueryBuilder();
    $query->delete('photo_frames_sources')
      ->where($query->expr()->eq('frame_id', $query->createNamedParameter($frameId, IQueryBuilder::PARAM_INT)))
      ->executeStatement();

    $query = $this->connection->getQueryBuilder();
    $query->delete('photo_frames_frames')
      ->where($query->expr()->eq('id', $query->createNamedParameter($frameId, IQueryBuilder::PARAM_INT)))
      ->executeStatement();

    $this->connection->commit();
  }
}
