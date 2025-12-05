<?php
declare(strict_types=1);

namespace app\controllers;

use app\core\ControllerHandler;
use app\models\Usuario;
use app\models\UsuarioDAO;

/**
 * ============================================================================
 *  UsuarioCtrl
 *  ----------------------------------------------------------------------------
 *  REST básico para administração de usuários:
 *    - GET    /usuario        → lista todos
 *    - GET    /usuario?id=1   → busca por id
 *    - POST   /usuario        → cria
 *    - PUT    /usuario        → atualiza
 *    - DELETE /usuario        → remove
 * ============================================================================
 */
class UsuarioCtrl extends ControllerHandler {
	
	private UsuarioDAO $usuarioDAO;
	
	public function __construct() {
		parent::__construct();
		$this->usuarioDAO = new UsuarioDAO();
	}
	
	/**
	 * Ponto de entrada chamado pelo Router.
	 */
	public function service(): void {
		$requestMethod = strtolower($this->getMethod());
		
		switch ($requestMethod) {
			case 'get'    : $this->doGet();    break;
			case 'post'   : $this->doPost();   break;
			case 'put'    : $this->doPut();    break;
			case 'delete' : $this->doDelete(); break;
			case 'options':
				$this->doOptions();
				break;
			default:
				$this->jsonEcho(
				[
				'error'  => 'METHOD_NOT_ALLOWED',
				'method' => $requestMethod
				],
				405
				);
		}
	}
	
	// ---------------------------------------------------------
	// GET → listar ou buscar um usuário por id
	// ---------------------------------------------------------
	protected function doGet(): void {
		$idUsuario = (int) $this->getParameter('idUsuario', 0);
		
		// GET /usuario?idUsuario=123 → busca 1
		if ($idUsuario > 0) {
			$usuario = $this->usuarioDAO->findById($idUsuario);
			
			if ($usuario === null) {
				$this->jsonEcho(['error' => 'NOT_FOUND'], 404);
			}
			
			if ($usuario instanceof Usuario) {
				$data = $usuario->toArray();
				unset($data['senha']); // nunca devolve a senha
				$this->jsonEcho(['data' => $data]);
			}
			
			// Se o DAO eventualmente retornar array
			if (is_array($usuario)) {
				unset($usuario['senha']);
				$this->jsonEcho(['data' => $usuario]);
			}
		}
		
		// GET /usuario → lista todos
		$usuarios = $this->usuarioDAO->findAll();
		
		$data = array_map(function ($item) {
			if ($item instanceof Usuario) {
				$row = $item->toArray();
				unset($row['senha']);
				return $row;
			}
			if (is_array($item)) {
				unset($item['senha']);
				return $item;
			}
			return $item;
		}, $usuarios);
			
			$this->jsonEcho(['data' => $data]);
	}
	
	// ---------------------------------------------------------
	// POST → criar novo usuário (admin / painel)
	// ---------------------------------------------------------
	protected function doPost(): void {
		$requestData = $this->getAllParameters(); // $_POST ou JSON
		
		$usuario = new Usuario();
		$usuario->load($requestData);
		
		// Defaults importantes
		if ($usuario->getIdNivelUsuario() === null) {
			$usuario->setIdNivelUsuario(1);
		}
		if ($usuario->getAtivo() === null || $usuario->getAtivo() === '') {
			$usuario->setAtivo('N');
		}
		
		try {
			$idGerado = $this->usuarioDAO->insert($usuario);
			if ($idGerado !== null) {
				$usuario->setIdUsuario((int)$idGerado);
			}
		} catch (\Throwable $exception) {
			$this->jsonEcho([
				'error'   => 'INSERT_FAILED',
				'message' => $exception->getMessage()
			],500 );
		}
		
		$data = $usuario->toArray();
		unset($data['senha']);
		
		$this->jsonEcho([
			'message' => 'Usuário criado com sucesso.',
			'data'    => $data
	    ], 201 );
	}
	
	// ---------------------------------------------------------
	// PUT → atualizar usuário existente
	// ---------------------------------------------------------
	protected function doPut(): void {
		$requestData = $this->getAllParameters();
		
		$idUsuario = (int)($requestData['idUsuario'] ?? 0);
		if ($idUsuario <= 0) {
			$this->jsonEcho(['error' => 'ID_REQUIRED'], 400);
		}
		
		// Carrega do banco
		$usuarioBanco = $this->usuarioDAO->findById($idUsuario);
		if ($usuarioBanco === null) {
			$this->jsonEcho(['error' => 'NOT_FOUND'], 404);
		}
		
		if (!$usuarioBanco instanceof Usuario) {
			$tmp = new Usuario();
			$tmp->load($usuarioBanco); // $usuarioBanco é array
			$usuarioBanco = $tmp;
		}
		
		// Atualiza apenas campos enviados (sem sobrescrever senha vazia, etc.)
		$usuarioAtualizado = $usuarioBanco;
		$usuarioAtualizado->load($requestData);
		
		// Regra especial de senha: se não vier no PUT, mantém a antiga
		if (!array_key_exists('senha', $requestData) || $requestData['senha'] === '' || $requestData['senha'] === null) {
			$usuarioAtualizado->setSenha($usuarioBanco->getSenha());
		}
		
		try {
			$linhas = $this->usuarioDAO->update($usuarioAtualizado);
		} catch (\Throwable $exception) {
			$this->jsonEcho(
					[
							'error'   => 'UPDATE_FAILED',
							'message' => $exception->getMessage()
					],
					500
					);
		}
		
		$data = $usuarioAtualizado->toArray();
		unset($data['senha']);
		
		$this->jsonEcho(
				[
						'message' => 'Usuário atualizado com sucesso.',
						'rows'    => $linhas,
						'data'    => $data
				]
				);
	}
	
	// ---------------------------------------------------------
	// DELETE → remoção
	// ---------------------------------------------------------
	protected function doDelete(): void {
		$requestData = $this->getAllParameters();
		$idUsuario   = (int)($requestData['idUsuario'] ?? 0);
		
		if ($idUsuario <= 0) {
			$this->jsonEcho(['error' => 'ID_REQUIRED'], 400);
		}
		
		try {
			$linhas = $this->usuarioDAO->delete($idUsuario);
		} catch (\Throwable $exception) {
			$this->jsonEcho(
					[
							'error'   => 'DELETE_FAILED',
							'message' => $exception->getMessage()
					],
					500
					);
		}
		
		$this->jsonEcho(
				[
						'message' => 'Usuário removido com sucesso.',
						'rows'    => $linhas
				]
				);
	}
	
	protected function doOptions(): void {
		$this->enableCors(true);
		$this->jsonEcho([], 204);
	}
}

// ----------------------------------------------------------------------
// PONTO DE ENTRADA DO ARQUIVO
// ----------------------------------------------------------------------
$controller = new UsuarioCtrl();
$controller->service();
