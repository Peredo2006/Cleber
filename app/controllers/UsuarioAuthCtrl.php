<?php
declare(strict_types=1);

namespace app\controllers;

use app\core\ControllerHandler;
use app\core\CodeGenerator;
use app\core\SenderMail;
use app\models\Usuario;
use app\models\UsuarioDAO;

/**
 * ============================================================================
 *  UsuarioAuthCtrl
 *  ----------------------------------------------------------------------------
 *  Responsável por:
 *    - GET  /usuarioAuth?email=...&senha=... → login
 *    - POST /usuarioAuth                      → cadastro de usuário (self-register)
 *
 *  Sessões:
 *    - $_SESSION['idUsuario']
 *    - $_SESSION['idNivelUsuario']
 *    - $_SESSION['isAdmin']  (true se idNivelUsuario === 7)
 * ============================================================================
 */
class UsuarioAuthCtrl extends ControllerHandler {
	
	private UsuarioDAO   $usuarioDAO;
	private CodeGenerator $codeGenerator;
	private SenderMail    $mailer;
	
	public function __construct() {
		parent::__construct();
		$this->usuarioDAO   = new UsuarioDAO();
		$this->codeGenerator = new CodeGenerator();
		$this->mailer        = new SenderMail();
	}
	
	public function service(): void {
		$requestMethod = strtolower($this->getMethod());
		
		switch ($requestMethod) {
			case 'get'    : $this->doGet();    break; // login
			case 'post'   : $this->doPost();   break; // cadastro
			case 'options': $this->doOptions(); break;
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
	// GET → login (email + senha em texto)
	// ---------------------------------------------------------
	protected function doGet(): void {
		$emailPlain = trim((string)$this->getParameter('email', ''));
		$senhaPlain = (string)$this->getParameter('senha', '');
		
		if ($emailPlain === '' || $senhaPlain === '') {
			$this->jsonEcho(
				[
					'error'   => 'EMAIL_AND_PASSWORD_REQUIRED',
					'email'   => $emailPlain,
					'message' => 'Informe email e senha.'
				],
				400
			);
		}
		
		$usuario = $this->usuarioDAO->findByCredentials($emailPlain, $senhaPlain);
		
		if ($usuario === null) {
			// limpa sessão em caso de falha
			unset($_SESSION['idUsuario'], $_SESSION['idNivelUsuario'], $_SESSION['isAdmin']);
			
			$this->jsonEcho(
				[
					'error'   => 'INVALID_CREDENTIALS',
					'message' => 'Email ou senha inválidos.'
				],
				401
			);
		}
		
		if (!$usuario instanceof Usuario) {
			$usuario = Usuario::fromArray($usuario);
		}
		
		if (!$usuario->isAtivo()) {
			unset($_SESSION['idUsuario'], $_SESSION['idNivelUsuario'], $_SESSION['isAdmin']);
			
			$this->jsonEcho(
				[
					'error'   => 'USER_INACTIVE',
					'message' => 'Usuário inativo.'
				],
				403
			);
		}
		
		$_SESSION['idUsuario']      = $usuario->getIdUsuario();
		$_SESSION['idNivelUsuario'] = $usuario->getIdNivelUsuario();
		$_SESSION['isAdmin']        = $usuario->isAdmin();
		
		$data = $usuario->toArray();
		unset($data['senha']);
		
		$this->jsonEcho(
			[
				'message' => 'LOGIN_OK',
				'data'    => $data,
				'session' => [
					'idUsuario'      => $_SESSION['idUsuario'],
					'idNivelUsuario' => $_SESSION['idNivelUsuario'],
					'isAdmin'        => $_SESSION['isAdmin'],
				]
			]
		);
	}
	
	// ---------------------------------------------------------
	// POST → cadastro de usuário (self-register)
	// ---------------------------------------------------------
	protected function doPost(): void {
		$requestData = $this->getAllParameters();
		
		$email = trim((string)($requestData['email'] ?? ''));
		$nome  = trim((string)($requestData['nome']  ?? ''));
		
		if ($email === '' || $nome === '') {
			$this->jsonEcho(
				[
					'error'   => 'INVALID_INPUT',
					'message' => 'Campos obrigatórios: email e nome.'
				],
				400
			);
		}
		
		// Gera senha inicial de 12 caracteres
		$senhaInicial = $this->codeGenerator->run(12);
		
		$usuario = new Usuario();
		$usuario->load($requestData);
		$usuario->setSenha($senhaInicial);
		
		// defaults importantes
		if ($usuario->getIdNivelUsuario() === null) {
			$usuario->setIdNivelUsuario(1);
		}
		$usuario->setAtivo('S');
		
		try {
			$idGerado = $this->usuarioDAO->insert($usuario);
			if ($idGerado !== null) {
				$usuario->setIdUsuario((int)$idGerado);
			}
		} catch (\Throwable $exception) {
			$this->jsonEcho(
				[
					'error'   => 'REGISTER_FAILED',
					'message' => $exception->getMessage()
				],
				500
			);
		}
		
		// Envia e-mail com a senha inicial
		try {
			$subject = 'Bem-vindo - Sua senha inicial';
			$body    = "Olá {$usuario->getNome()},\n\n".
					   "Seu cadastro foi realizado com sucesso.\n".
					   "Sua senha inicial é: {$senhaInicial}\n\n".
					   "Recomendamos que altere sua senha após o primeiro acesso.\n\n".
					   "Atenciosamente,\nSistema";
			
			$this->mailer->send(
				$usuario->getEmail() ?? '',
				$usuario->getNome()  ?? '',
				$subject,
				nl2br($body)
			);
			
			$emailEnviado = true;
		} catch (\Throwable $exception) {
			$emailEnviado = false;
		}
		
		$data = $usuario->toArray();
		unset($data['senha']); // não devolve a senha na resposta
		
		$this->jsonEcho(
			[
				'message'     => 'Usuário cadastrado com sucesso.',
				'data'        => $data,
				'emailSent'   => $emailEnviado
				// Se quiser ver a senha em ambiente de DEV, pode adicionar aqui, mas não é recomendado em produção.
			],
			201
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
$controller = new UsuarioAuthCtrl();
$controller->service();
