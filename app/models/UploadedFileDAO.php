<?php
declare ( strict_types = 1 )
	;

namespace app\models;

use app\core\DBQuery;

class UploadedFileDAO extends DBQuery {
	public function __construct() {
		parent::__construct ( 'uploadedFiles', 'idFile, filename, extension, ownerId, groupId, permOwner, permGroup, permOthers, path, mimeType, sizeBytes, createdAt, updatedAt', 'idFile' );
	}
	
	public function findByFilename(string $filename): ?array {
		$this->addCondition ( 'AND', 'filename', '=', $filename )->addLimit ( 1 );
		$rows = $this->select ();
		return $rows [0] ?? null;
	}
	
	public function findById(int $id): ?array {
		$this->addCondition ( 'AND', 'idFile', '=', $id )->addLimit ( 1 );
		$rows = $this->select ();
		return $rows [0] ?? null;
	}
}
