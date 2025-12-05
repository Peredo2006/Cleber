<?php
declare ( strict_types = 1 );

namespace app\models;

class UploadedFile {
	private ?int 	$idFile = null;
	private ?string $filename = null;
	private ?string $extension = null;
	private ?int 	$ownerId = null;
	private ?int 	$groupId = null;
	private int 	$permOwner = 7;
	private int 	$permGroup = 7;
	private int 	$permOthers = 7;
	private string 	$path = '';
	private ?string $mimeType = null;
	private ?int 	$sizeBytes = null;
	private ?string $createdAt = null;
	private ?string $updatedAt = null;
	
	public function __construct() {
		
		
	}

	public function fromArray(array $data): void {
		foreach ( $data as $key => $value ) {
			$prop = $key;
			if (property_exists ( $this, $prop )) {
				$this->$prop = $value;
			}
		}
	}
	public function toArray(): array {
		return [ 
				'idFile' 	=> $this->idFile,
				'filename' 	=> $this->filename,
				'extension' => $this->extension,
				'ownerId' 	=> $this->ownerId,
				'groupId' 	=> $this->groupId,
				'permOwner' => $this->permOwner,
				'permGroup' => $this->permGroup,
				'permOthers'=> $this->permOthers,
				'path' 		=> $this->path,
				'mimeType' 	=> $this->mimeType,
				'sizeBytes' => $this->sizeBytes,
				'createdAt' => $this->createdAt,
				'updatedAt' => $this->updatedAt
		];
	}

	public function getIdFile(): ?int {
		return $this->idFile;
	}
	public function setIdFile(?int $v): void {
		$this->idFile = $v;
	}
	public function getFilename(): ?string {
		return $this->filename;
	}
	public function setFilename(?string $v): void {
		$this->filename = $v;
	}
	public function getExtension(): ?string {
		return $this->extension;
	}
	public function setExtension(?string $v): void {
		$this->extension = $v;
	}
	public function getOwnerId(): ?int {
		return $this->ownerId;
	}
	public function setOwnerId(?int $v): void {
		$this->ownerId = $v;
	}
	public function getGroupId(): ?int {
		return $this->groupId;
	}
	public function setGroupId(?int $v): void {
		$this->groupId = $v;
	}
	public function getPermOwner(): int {
		return $this->permOwner;
	}
	public function setPermOwner(int $v): void {
		$this->permOwner = max ( 0, min ( 7, $v ) );
	}
	public function getPermGroup(): int {
		return $this->permGroup;
	}
	public function setPermGroup(int $v): void {
		$this->permGroup = max ( 0, min ( 7, $v ) );
	}
	public function getPermOthers(): int {
		return $this->permOthers;
	}
	public function setPermOthers(int $v): void {
		$this->permOthers = max ( 0, min ( 7, $v ) );
	}
	public function getPath(): string {
		return $this->path;
	}
	public function setPath(string $v): void {
		$this->path = $v;
	}
	public function getMimeType(): ?string {
		return $this->mimeType;
	}
	public function setMimeType(?string $v): void {
		$this->mimeType = $v;
	}
	public function getSizeBytes(): ?int {
		return $this->sizeBytes;
	}
	public function setSizeBytes(?int $v): void {
		$this->sizeBytes = $v;
	}
	public function getCreatedAt(): ?string {
		return $this->createdAt;
	}
	public function setCreatedAt(?string $v): void {
		$this->createdAt = $v;
	}
	public function getUpdatedAt(): ?string {
		return $this->updatedAt;
	}
	public function setUpdatedAt(?string $v): void {
		$this->updatedAt = $v;
	}
}
