<?php

declare(strict_types=1);

namespace OCA\PhotoFrames\Source\Album;

use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\Files\IMimeTypeLoader;
use OCP\IDBConnection;

/**
 * Reads albums (and their files) from the Photos app tables.
 */
class AlbumMapper
{
  private IDBConnection $connection;
  private IMimeTypeLoader $mimeTypeLoader;

  public function __construct(IDBConnection $connection, IMimeTypeLoader $mimeTypeLoader)
  {
    $this->connection = $connection;
    $this->mimeTypeLoader = $mimeTypeLoader;
  }

  /**
   * Albums the user owns or collaborates on, optionally restricted to the given ids.
   *
   * @param int[]|null $albumIds
   * @return Album[]
   */
  public function getAvailableAlbums(string $userId, ?array $albumIds = null): array
  {
    return array_merge(
      $this->getForUser($userId, $albumIds),
      $this->getSharedAlbumsForCollaborator($userId, $albumIds),
    );
  }

  /**
   * @param int[]|null $albumIds
   * @return Album[]
   */
  public function getForUser(string $userId, ?array $albumIds = null): array
  {
    if ($albumIds === []) {
      return [];
    }

    $query = $this->connection->getQueryBuilder();
    $query->select("album_id", "name", "created")
      ->from("photos_albums")
      ->where($query->expr()->eq('user', $query->createNamedParameter($userId)));

    if ($albumIds !== null) {
      $query->andWhere($query->expr()->in('album_id', $query->createNamedParameter($albumIds, IQueryBuilder::PARAM_INT_ARRAY)));
    }

    $rows = $query->executeQuery()->fetchAll();
    return array_map(function (array $row) {
      return new Album((int) $row['album_id'], $row['name']);
    }, $rows);
  }

  /**
   * @param int[]|null $albumIds
   * @return Album[]
   */
  public function getSharedAlbumsForCollaborator(string $collaboratorId, ?array $albumIds = null): array
  {
    if ($albumIds === []) {
      return [];
    }

    $query = $this->connection->getQueryBuilder();
    $query
      ->select("a.album_id", "name", "user", "created")
      ->from("photos_albums_collabs", "c")
      ->leftJoin("c", "photos_albums", "a", $query->expr()->eq("a.album_id", "c.album_id"))
      ->where($query->expr()->eq('collaborator_id', $query->createNamedParameter($collaboratorId)))
      ->andWhere($query->expr()->eq('collaborator_type', $query->createNamedParameter(0, IQueryBuilder::PARAM_INT)));

    if ($albumIds !== null) {
      $query->andWhere($query->expr()->in('c.album_id', $query->createNamedParameter($albumIds, IQueryBuilder::PARAM_INT_ARRAY)));
    }

    $rows = $query->executeQuery()->fetchAll();
    return array_map(function (array $row) {
      return new Album(
        (int) $row['album_id'],
        $row['name'] . ' (' . $row['user'] . ')',
      );
    }, $rows);
  }

  /**
   * The album, if the user owns it or is a user collaborator on it.
   */
  public function findAvailableAlbum(string $userId, int $albumId): ?Album
  {
    return $this->getAvailableAlbums($userId, [$albumId])[0] ?? null;
  }

  /**
   * True when the user owns the album or is a user collaborator on it.
   */
  public function isAccessibleBy(string $userId, int $albumId): bool
  {
    return $this->findAvailableAlbum($userId, $albumId) !== null;
  }

  /**
   * @param int[]|null $fileIds
   * @return AlbumFile[]
   */
  public function getFiles(int $albumId, ?array $fileIds = null): array
  {
    $query = $this->connection->getQueryBuilder();
    $query->select("album_files.file_id", "added", "owner", "mtime", "mimetype")
      ->from("photos_albums_files", "album_files")
      ->innerJoin('album_files', 'filecache', "file", $query->expr()->eq('album_files.file_id', 'file.fileid'))
      ->where($query->expr()->eq('album_files.album_id', $query->createNamedParameter($albumId, IQueryBuilder::PARAM_INT)));

    if ($fileIds !== null) {
      $query->andWhere($query->expr()->in('album_files.file_id', $query->createNamedParameter($fileIds, IQueryBuilder::PARAM_INT_ARRAY)));
    }

    $rows = $query->executeQuery()->fetchAll();

    return array_map(fn(array $row) => $this->mapRowToAlbumFile($row), $rows);
  }

  private function mapRowToAlbumFile(array $row): AlbumFile
  {
    return new AlbumFile(
      (int) $row['file_id'],
      $row['owner'],
      $this->mimeTypeLoader->getMimetypeById((int) $row['mimetype']),
      (int) $row['added'],
      (int) ($row['mtime'] ?? 0),
    );
  }
}
