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
 *  UsuarioPasswordResetCtrl
 *  ----------------------------------------------------------------------------
 *  Responsável por:
 *    - POST /usuarioPasswordReset  → gerar nova senha aleatória e enviar por e-mail
 *
 *  Entrada (POST):
 *    - email (obrigatório)
 * ============================================================================
 */
class UsuarioPasswordResetCtrl extends ControllerHandler {
	
	private UsuarioDAO    $usuarioDAO;
	private CodeGenerator $codeGenerator;
	private SenderMail    $mailer;
	
	public function __construct() {
		parent::__construct();
		$this->usuarioDAO    = new UsuarioDAO();
		$this->codeGenerator = new CodeGenerator();
		$this->mailer        = new SenderMail();
	}
	
	public function service(): void {
		$requestMethod = strtolower($this->getMethod());
		
		switch ($requestMethod) {
			case 'post'   : $this->doPost();   break;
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
	// POST → reset de senha
	// ---------------------------------------------------------
	protected function doPost(): void {
		$requestData = $this->getAllParameters();
		$email       = trim((string)($requestData['email'] ?? ''));
		
		if ($email === '') {
			$this->jsonEcho( [
					'error'   => 'EMAIL_REQUIRED',
					'message' => 'Informe o email para resetar a senha.'
			], 400 );
		}
		
		$usuario = $this->usuarioDAO->findByEmail($email);
		if ($usuario === null) {
			$this->jsonEcho([
				'error'   => 'USER_NOT_FOUND',
				'message' => 'Não há usuário cadastrado com este email.'
			],404 );
		}
		
		if (!$usuario instanceof Usuario) {
			$usuario = Usuario::fromArray($usuario);
		}
		
		// Gera nova senha aleatória
		$novaSenha = $this->codeGenerator->run(12);
		$usuario->setSenha($novaSenha);
		
		try {
			$linhas = $this->usuarioDAO->update($usuario);
		} catch (\Throwable $exception) {
			$this->jsonEcho(
				[
					'error'   => 'RESET_FAILED',
					'message' => $exception->getMessage()
				],
				500
			);
		}
		
		// Envia e-mail com a nova senha
		try {
			$subject = 'Redefinição de Senha';
			$body    = "Olá {$usuario->getNome()},\n\n".
					   "Sua senha foi redefinida com sucesso.\n".
					   "Sua nova senha é: {$novaSenha}\n\n".
					   "Recomendamos que altere essa senha após o próximo login.\n\n".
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
		
		$this->jsonEcho(
			[
				'message'   => 'Senha redefinida com sucesso. Verifique seu e-mail.',
				'rows'      => $linhas,
				'emailSent' => $emailEnviado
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
$controller = new UsuarioPasswordResetCtrl();
$controller->service();
