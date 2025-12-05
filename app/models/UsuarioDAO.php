<?php
declare(strict_types=1);

namespace app\models;

use app\core\DBQuery;
use InvalidArgumentException;
use RuntimeException;

/**
 * ============================================================================
 *  ZaitTiny Framework - UsuarioDAO
 *  ----------------------------------------------------------------------------
 *  DAO especializado da tabela `usuarios`, baseado em DBQuery.
 * 
 *  Regras implementadas:
 *   - insert() já faz hash da senha (password_hash)
 *   - update() preserva a senha antiga se não vier senha nova ou vier vazia
 *   - idNivelUsuario = 1 se não informado ou vazio
 *   - authenticate(email, senhaEmTexto) com password_verify()
 * ============================================================================
 */
class UsuarioDAO extends DBQuery {
	
	/** Nome da tabela */
	private string $usuariosTableName  = 'usuarios';
	
	/** Campos da tabela (na mesma ordem do schema) */
	private string $usuariosFieldNames =
		'idUsuario, email, senha, idNivelUsuario, nome, cpf, endereco, bairro, cidade, uf, cep, telefone, foto, ativo';
	
	/** Chave primária */
	private string $usuariosPrimaryKey = 'idUsuario';
	
	public function __construct() {
		// Chama o construtor da DBQuery com os metadados da tabela de usuários
		parent::__construct(
			$this->usuariosTableName,
			$this->usuariosFieldNames,
			$this->usuariosPrimaryKey
		);
	}
	
	// =====================================================================
	// Helpers de senha
	// =====================================================================
	
	private function hashPassword(string $plainPassword): string {
		return \password_hash($plainPassword, PASSWORD_DEFAULT);
	}
	
	private function verifyPassword(string $plainPassword, string $hashFromDatabase): bool {
		return \password_verify($plainPassword, $hashFromDatabase);
	}
	
	private function needsRehash(string $hashFromDatabase): bool {
		return \password_needs_rehash($hashFromDatabase, PASSWORD_DEFAULT);
	}
	
	// =====================================================================
	// Consultas básicas
	// =====================================================================
	
	/** Lista usuários com paginação simples */
	public function findAll(int $limit = 100, int $offset = 0): array {
		$this->addOrderBy('idUsuario ASC')
		     ->addLimit($limit, $offset);
		
		return $this->select();
	}
	
	/** Busca um usuário por ID; retorna array associativo ou null */
	public function findById(int $idUsuario): ?array {
		$this->addCondition('AND', 'idUsuario', '=', $idUsuario)
		     ->addLimit(1);
		$rows = $this->select();
		return $rows[0] ?? null;
	}
	
	/** Busca um usuário por email; retorna array associativo ou null */
	public function findByEmail(string $email): ?array {
		$this->addCondition('AND', 'email', '=', $email)
		     ->addLimit(1);
		
		$rows = $this->select();
		return $rows[0] ?? null;
	}
	
	/** Verifica se já existe usuário com o email informado */
	public function existsByEmail(string $email): bool {
		return $this->findByEmail($email) !== null;
	}
	
	/** Verifica se já existe usuário com o CPF informado */
	public function existsByCpf(?string $cpf): bool {
		if ($cpf === null || $cpf === '') {
			return false;
		}
		
		$this->addCondition('AND', 'cpf', '=', $cpf)
		     ->addLimit(1);
		
		$rows = $this->select();
		return !empty($rows);
	}
	
	// =====================================================================
	// INSERT com hash de senha
	// =====================================================================
	
	/**
	 * Insere um usuário.
	 * Espera array associativo compatível com os campos da tabela.
	 * - Aplica hash na senha
	 * - Define idNivelUsuario = 1 se não informado
	 * - Se não vier "ativo", o banco cuida (default 'N') ou você pode forçar aqui
	 */
	public function insert(array $usuarioData): string {
		$prepared = $this->prepareDataForPersist($usuarioData, false, null);
		return parent::insert($prepared);
	}
	
	// =====================================================================
	// UPDATE inteligente (preserva senha se não vier nova)
	// =====================================================================
	
	/**
	 * Atualiza usuário.
	 * Regra:
	 * - Exige idUsuario
	 * - Carrega do banco o registro atual
	 * - Faz merge: dados novos sobrescrevem os antigos
	 * - Se senha não vier ou vier vazia, mantém a senha antiga
	 * - Se senha nova vier, aplica hash
	 */
	public function update(array $usuarioData): int {
		if (!isset($usuarioData['idUsuario']) || (int)$usuarioData['idUsuario'] <= 0) {
			throw new InvalidArgumentException('idUsuario é obrigatório para atualizar o usuário.');
		}
		
		$idUsuario    = (int)$usuarioData['idUsuario'];
		$registroAtual = $this->findById($idUsuario);
		
		if ($registroAtual === null) {
			throw new RuntimeException('Usuário não encontrado para atualização.');
		}
		
		// Merge dos dados: o que vier no array novo sobrescreve o antigo
		$merged = array_merge($registroAtual, $usuarioData);
		
		$prepared = $this->prepareDataForPersist($merged, true, $registroAtual);
		return parent::update($prepared);
	}
	
	// =====================================================================
	// DELETE (por id)
	// =====================================================================
	
	public function deleteById(int $idUsuario): int {
		// DBQuery::delete() normaliza as colunas internamente,
		// então basta passar a PK que o WHERE será montado.
		return parent::delete(['idUsuario' => $idUsuario]);
	}
	
	// =====================================================================
	// Autenticação
	// =====================================================================
	
	/**
	 * Autentica usuário.
	 * - Busca email + ativo = 'S'
	 * - Compara password com password_verify()
	 * - Se OK, retorna array do usuário
	 * - Se falhar, retorna null
	 */
	public function authenticate(string $email, string $plainPassword): ?array {
		$this->addCondition('AND', 'email', '=', $email)
		     ->addCondition('AND', 'ativo', '=', 'S')
		     ->addLimit(1);
		
		$rows = $this->select();
		if (!$rows) {
			return null;
		}
		
		$usuarioRow       = $rows[0];
		$hashFromDatabase = (string)($usuarioRow['senha'] ?? '');
		
		if ($hashFromDatabase === '' || !$this->verifyPassword($plainPassword, $hashFromDatabase)) {
			return null;
		}
		
		// Opcional: rehash se o algoritmo/custo tiver mudado
		if ($this->needsRehash($hashFromDatabase)) {
			$usuarioRow['senha'] = $this->hashPassword($plainPassword);
			parent::update($usuarioRow);
		}
		
		return $usuarioRow;
	}
	
	// =====================================================================
	// Normalização e regras específicas de persistência
	// =====================================================================
	
	/**
	 * Centraliza as regras de negócio de INSERT/UPDATE:
	 * - idNivelUsuario padrão = 1 se não informado
	 * - Se for update e senha não vier, mantém a do banco
	 * - Se senha vier vazia em update, também mantém a do banco
	 * - Se for insert, senha é obrigatória e sempre hasheada
	 * - Garante que só campos válidos (getFieldsName()) sejam enviados ao DBQuery
	 *
	 * @param array      $usuarioData   Dados vindos do controller/formulário
	 * @param bool       $isUpdate      true para update, false para insert
	 * @param array|null $registroAtual Linha atual do banco (somente em update)
	 */
	private function prepareDataForPersist(array $usuarioData, bool $isUpdate, ?array $registroAtual): array {
		$prepared = $usuarioData;
		
		// idNivelUsuario padrão = 1
		if (empty($prepared['idNivelUsuario'])) {
			$prepared['idNivelUsuario'] = 1;
		}
		
		// Tratamento da senha
		if (array_key_exists('senha', $prepared)) {
			$senhaInformada = (string)$prepared['senha'];
			
			if ($isUpdate) {
				// Update: se senha vier vazia, mantém a antiga
				if ($senhaInformada === '' && $registroAtual !== null && isset($registroAtual['senha'])) {
					$prepared['senha'] = $registroAtual['senha'];
				} else {
					$prepared['senha'] = $this->hashPassword($senhaInformada);
				}
			} else {
				// Insert: senha deve existir e não ser vazia
				if ($senhaInformada === '') {
					throw new InvalidArgumentException('Senha não pode ser vazia para novo usuário.');
				}
				$prepared['senha'] = $this->hashPassword($senhaInformada);
			}
		} elseif ($isUpdate && $registroAtual !== null && isset($registroAtual['senha'])) {
			// Se a chave "senha" nem existir no update, mantém a antiga
			$prepared['senha'] = $registroAtual['senha'];
		}
		
		// Filtra somente campos da tabela
		$allowedFields = $this->getFieldsName(); // vem da DBQuery
		$cleanData     = [];
		
		foreach ($allowedFields as $fieldName) {
			$cleanData[$fieldName] = $prepared[$fieldName] ?? null;
		}
		return $cleanData;
	}
}
