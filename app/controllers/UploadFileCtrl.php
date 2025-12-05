<?php
declare(strict_types=1);

namespace app\controllers;

use app\core\ControllerHandler;
use app\models\UploadedFile;
use app\models\UploadedFileDAO;

class UploadFileCtrl extends ControllerHandler {
	
	private UploadedFileDAO $uploadedFileDAO;
	private string $uploadDirectory;
	
	public function __construct() {
		parent::__construct();
		$this->enableCors(true);
		
		$this->uploadedFileDAO = new UploadedFileDAO();
		$this->uploadDirectory = $_SESSION['config']['path']['uploadDir'] ?? 'app/uploads';
		$this->ensureUploadDirectoryExists();
	}
	
	
	// GET : buscar arquivo (por idFile ou filename), respeitando privilégios
	protected function doGet(): void {
		$idFileParam   = $this->getParameter('idFile', null);
		$filenameParam = $this->getParameter('filename', null);
		
		if ($idFileParam === null && $filenameParam === null) {
			$this->jsonEcho([
					'error'   => 'PARAMS_REQUIRED',
					'message' => 'Informe idFile ou filename.'
			], 400);
		}
		$uploadedFile = null;
		if ($idFileParam !== null) {
			$idFile = (int)$idFileParam;
			if ($idFile <= 0) {
				$this->jsonEcho( [
						'error'   => 'INVALID_ID',
						'message' => 'idFile deve ser um inteiro positivo.'
				], 400 );
			}
			$uploadedFile = $this->uploadedFileDAO->findById($idFile);
		} else {
			$filename = trim((string)$filenameParam);
			if ($filename === '') {
				$this->jsonEcho( [
						'error'   => 'INVALID_FILENAME',
						'message' => 'filename não pode ser vazio.'
				], 400 );
			}
			$uploadedFile = $this->uploadedFileDAO->findByFilename($filename);
		}
		
		if ($uploadedFile === null) {
			$this->jsonEcho( [
					'error'   => 'NOT_FOUND',
					'message' => 'Arquivo não encontrado.'
			], 404 );
		}
		
		// Verifica permissões com base na sessão
		if (!$this->canCurrentUserRead($uploadedFile)) {
			$this->jsonEcho([
					'error'   => 'FORBIDDEN',
					'message' => 'Você não possui permissão para acessar este arquivo.'
			], 403 );
		}
		
		$path = $uploadedFile->getPath();
		if (!is_file($path) || !is_readable($path)) {
			$this->jsonEcho([
					'error'   => 'FILE_MISSING',
					'message' => 'O registro existe, mas o arquivo físico não foi encontrado.'
			], 500);
		}
		
		// Conteúdo deve ser exatamente o que foi salvo (data URL completo em base64)
		$base64DataUrl = file_get_contents($path);
		$this->jsonEcho([
				'idFile'      => $uploadedFile->getIdFile(),
				'filename'    => $uploadedFile->getFilename(),
				'mimeType'    => $uploadedFile->getMimeType(),
				'extension'   => $uploadedFile->getExtension(),
				'ownerId'     => $uploadedFile->getOwnerId(),
				'groupId'     => $uploadedFile->getGroupId(),
				'permOwner'   => $uploadedFile->getPermOwner(),
				'permGroup'   => $uploadedFile->getPermGroup(),
				'permOthers'  => $uploadedFile->getPermOthers(),
				'base64-data' => $base64DataUrl,
		]);
	}
	
	
	// POST : salvar arquivo público (qualquer um pode ler depois)
	
	protected function doPost(): void {
		$base64DataUrl = (string)$this->getParameter('base64-data', '');
		$mimeType      = (string)$this->getParameter('mime-type', '');
		
		if ($base64DataUrl === '' || $mimeType === '') {
			$this->jsonEcho([
					'error'   => 'INVALID_PARAMS',
					'message' => 'É necessário enviar base64-data e mime-type.'
			], 400 );
		}
		
		// Arquivo público:
		// - Não depende de usuário logado
		// - ownerId e groupId podem ser null
		// - permissões 7,7,7 (qualquer um pode ler)
		$uploadedFile = new UploadedFile();
		
		$uploadedFile->setOwnerId(null);
		$uploadedFile->setGroupId(null);
		$uploadedFile->setPermOwner(7);
		$uploadedFile->setPermGroup(7);
		$uploadedFile->setPermOthers(7);
		
		$extension = $this->mimeToExtension($mimeType);
		$uploadedFile->setExtension($extension);
		$uploadedFile->setMimeType($mimeType);
		
		$filename  = $this->generateFilename($extension);
		$fullPath  = rtrim($this->uploadDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
		
		$uploadedFile->setFilename($filename);
		$uploadedFile->setPath($fullPath);
		$uploadedFile->setSizeBytes(strlen($base64DataUrl));
		
		// Salva o conteúdo exatamente como veio (data URL completo)
		if (file_put_contents($fullPath, $base64DataUrl) === false) {
			$this->jsonEcho([
					'error'   => 'FILE_WRITE_ERROR',
					'message' => 'Falha ao gravar o arquivo em disco.'
			], 500);
		}
		
		$idFile = $this->uploadedFileDAO->insert($uploadedFile);
		$uploadedFile->setIdFile($idFile);
		
		$this->jsonEcho( [
				'message'  => 'Arquivo público salvo com sucesso.',
				'idFile'   => $uploadedFile->getIdFile(),
				'filename' => $uploadedFile->getFilename(),
				'path'     => $uploadedFile->getPath(),
		], 201 );
	}
	
	// PUT : salvar arquivo restrito (somente dono / grupo / admin podem ler)
	protected function doPut(): void {
		$base64DataUrl = (string)$this->getParameter('base64-data', '');
		$mimeType      = (string)$this->getParameter('mime-type', '');
		
		if ($base64DataUrl === '' || $mimeType === '') {
			$this->jsonEcho( [
					'error'   => 'INVALID_PARAMS',
					'message' => 'É necessário enviar base64-data e mime-type.'
			], 400 );
		}
		
		// Upload restrito exige usuário logado
		$currentUserId   = $_SESSION['idUsuario']      ?? null;
		$currentGroupId  = $_SESSION['idNivelUsuario'] ?? null;
		
		if ($currentUserId === null) {
			$this->jsonEcho([
					'error'   => 'AUTH_REQUIRED',
					'message' => 'É necessário estar autenticado para enviar arquivo restrito (PUT).'
			], 401 );
		}
		
		$uploadedFile = new UploadedFile();
		
		// Dono e grupo vindo da sessão
		$uploadedFile->setOwnerId((int)$currentUserId);
		$uploadedFile->setGroupId($currentGroupId !== null ? (int)$currentGroupId : null);
		
		// Permissões padrão para restrito:
		// - Dono: 7 (rwx)
		// - Grupo: 7 (rwx)
		// - Outros: 0 (nenhum)
		$uploadedFile->setPermOwner(7);
		$uploadedFile->setPermGroup(7);
		$uploadedFile->setPermOthers(0);
		
		// Permite override opcional (se quiser, via request)
		$permOwnerOverride  = $this->getParameter('permOwner', null);
		$permGroupOverride  = $this->getParameter('permGroup', null);
		$permOthersOverride = $this->getParameter('permOthers', null);
		
		if ($permOwnerOverride !== null) {
			$uploadedFile->setPermOwner((int)$permOwnerOverride);
		}
		if ($permGroupOverride !== null) {
			$uploadedFile->setPermGroup((int)$permGroupOverride);
		}
		if ($permOthersOverride !== null) {
			$uploadedFile->setPermOthers((int)$permOthersOverride);
		}
		
		$extension = $this->mimeToExtension($mimeType);
		$uploadedFile->setExtension($extension);
		$uploadedFile->setMimeType($mimeType);
		
		$filename  = $this->generateFilename($extension);
		$fullPath  = rtrim($this->uploadDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
		
		$uploadedFile->setFilename($filename);
		$uploadedFile->setPath($fullPath);
		$uploadedFile->setSizeBytes(strlen($base64DataUrl));
		
		if (file_put_contents($fullPath, $base64DataUrl) === false) {
			$this->jsonEcho( [
					'error'   => 'FILE_WRITE_ERROR',
					'message' => 'Falha ao gravar o arquivo em disco.'
			], 500 );
		}
		
		$idFile = $this->uploadedFileDAO->insert($uploadedFile);
		$uploadedFile->setIdFile($idFile);
		
		$this->jsonEcho ([
				'message' => 'Arquivo restrito salvo com sucesso.',
				'idFile' => $uploadedFile->getIdFile (),
				'filename' => $uploadedFile->getFilename (),
				'path' => $uploadedFile->getPath ()
		], 201 );
	}
	
	private function ensureUploadDirectoryExists(): void {
		if (!is_dir($this->uploadDirectory)) {
			@mkdir($this->uploadDirectory, 0775, true);
		}
	}
	
	//Gera o filename no formato: YYYY-mm-dd HH:ii:ss.u.ext.base64 mantendo seu padrão, mas sanitizando a extensão
	private function generateFilename(string $extension): string {
		$extensionSanitized = preg_replace('/[^a-zA-Z0-9]+/', '_', $extension);
		$extensionSanitized = $extensionSanitized !== '' ? $extensionSanitized : 'bin';
		$date = date('Y-m-d H:i:s.u');
		return "{$date}.{$extensionSanitized}.base64";
	}
	
	/**
	 * Converte MIME em extensão.
	 * Se não reconhecer, devolve "bin".
	 */
	private function mimeToExtension(string $mimeType): string {
		$mimeType = strtolower(trim($mimeType));
		$map = [
				'image/jpeg' => 'jpg',
				'image/jpg'  => 'jpg',
				'image/png'  => 'png',
				'image/gif'  => 'gif',
				'image/webp' => 'webp',
				'image/svg+xml' => 'svg',
				'application/pdf' => 'pdf',
				'text/plain'      => 'txt',
				'audio/mpeg'      => 'mp3',
				'audio/wav'       => 'wav',
				'video/mp4'       => 'mp4',
		];
		
		if (isset($map[$mimeType])) {
			return $map[$mimeType];
		}
		$alt = preg_replace('/[^a-z0-9]+/i', '_', $mimeType);
		return $alt !== '' ? $alt : 'bin';
	}
	
	/**
	 * Verifica se o usuário atual (sessão) pode ler o arquivo
	 * Regras:
	 *  - Se não houver ownerId e groupId : público (permOthers é considerado, mas na prática é 7 no POST)
	 *  - Se isAdmin = true : sempre pode
	 *  - Se ownerId = idUsuario e permOwner & 4 : pode
	 *  - Se groupId = idNivelUsuario e permGroup & 4 : pode
	 *  - Caso contrário, verifica permOthers & 4
	 */
	private function canCurrentUserRead(UploadedFile $uploadedFile): bool {
		$ownerId   = $uploadedFile->getOwnerId();
		$groupId   = $uploadedFile->getGroupId();
		$permOwner = $uploadedFile->getPermOwner();
		$permGroup = $uploadedFile->getPermGroup();
		$permOthers= $uploadedFile->getPermOthers();
		
		$currentUserId      = $_SESSION['idUsuario']      ?? null;
		$currentGroupId     = $_SESSION['idNivelUsuario'] ?? null;
		$currentIsAdminFlag = $_SESSION['isAdmin']        ?? false;
		
		// Se não há dono e nem grupo: consideramos "público"
		if ($ownerId === null && $groupId === null) {
			// Se quiser ser rígido, ainda pode checar permOthers & 4
			return (($permOthers & 4) !== 0);
		}
		
		// Admin sempre pode
		if ($currentIsAdminFlag === true) {
			return true;
		}
		
		// Dono com permissão de leitura
		if ($currentUserId !== null && $ownerId !== null && (int)$currentUserId === (int)$ownerId) {
			if (($permOwner & 4) !== 0) {
				return true;
			}
		}
		if ($currentGroupId !== null && $groupId !== null && (int)$currentGroupId === (int)$groupId) {
			if (($permGroup & 4) !== 0) {
				return true;
			}
		}
		if (($permOthers & 4) !== 0) {
			return true;
		}
		return false;
	}
}

(new UploadFileCtrl())->service();
