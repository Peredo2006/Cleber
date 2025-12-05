<?php
declare(strict_types=1);

namespace app\models;

/**
 * ============================================================================
 *  ZaitTiny Framework - Model Usuario
 *  ----------------------------------------------------------------------------
 *  Representa a entidade da tabela `usuarios`.
 *
 *  Campos:
 *   - idUsuario      (int, PK, auto_increment)
 *   - email          (varchar(100), único)
 *   - senha          (varchar(255), hash)
 *   - idNivelUsuario (int, FK para nivelUsuarios, default 1)
 *   - nome           (varchar(50))
 *   - cpf            (varchar(14), único)
 *   - endereco       (varchar(50))
 *   - bairro         (varchar(30))
 *   - cidade         (varchar(50))
 *   - uf             (varchar(2))
 *   - cep            (varchar(9))
 *   - telefone       (varchar(15))
 *   - foto           (varchar(255))
 *   - ativo          (varchar(1), 'S' ou 'N', default 'N')
 * ============================================================================
 */
class Usuario {
	
	private ?int    $idUsuario      = null;
	private ?string $email          = null;
	private ?string $senha          = null;   // em texto simples no Model; o DAO faz o hash
	private ?int    $idNivelUsuario = 1;
	private ?string $nome           = null;
	private ?string $cpf            = null;
	private ?string $endereco       = null;
	private ?string $bairro         = null;
	private ?string $cidade         = null;
	private ?string $uf             = null;
	private ?string $cep            = null;
	private ?string $telefone       = null;
	private ?string $foto           = null;
	private ?string $ativo          = 'N';    // 'S' ou 'N'
	
	/**
	 * Construtor vazio para permitir:
	 *   $usuario = new Usuario();
	 *   $usuario->load($_POST);
	 */
	public function __construct() {
	}
	
	/**
	 * Carrega dados vindos de um array (ex.: $_POST, $_GET, JSON, etc.).
	 * Apenas atribui se a chave existir no array.
	 */
	public function load(array $data): self {
		if (array_key_exists('idUsuario', $data)) {
			$this->idUsuario = $data['idUsuario'] !== null ? (int)$data['idUsuario'] : null;
		}
		if (array_key_exists('email', $data)) {
			$this->email = $data['email'] !== null ? trim((string)$data['email']) : null;
		}
		if (array_key_exists('senha', $data)) {
			// senha em texto simples; o hash é responsabilidade do DAO
			$this->senha = $data['senha'] !== null ? (string)$data['senha'] : null;
		}
		if (array_key_exists('idNivelUsuario', $data)) {
			$this->idNivelUsuario = $data['idNivelUsuario'] !== null
			? (int)$data['idNivelUsuario']
			: 1;
		}
		if (array_key_exists('nome', $data)) {
			$this->nome = $data['nome'] !== null ? trim((string)$data['nome']) : null;
		}
		if (array_key_exists('cpf', $data)) {
			$this->cpf = $data['cpf'] !== null ? trim((string)$data['cpf']) : null;
		}
		if (array_key_exists('endereco', $data)) {
			$this->endereco = $data['endereco'] !== null ? trim((string)$data['endereco']) : null;
		}
		if (array_key_exists('bairro', $data)) {
			$this->bairro = $data['bairro'] !== null ? trim((string)$data['bairro']) : null;
		}
		if (array_key_exists('cidade', $data)) {
			$this->cidade = $data['cidade'] !== null ? trim((string)$data['cidade']) : null;
		}
		if (array_key_exists('uf', $data)) {
			$this->uf = $data['uf'] !== null ? strtoupper(substr((string)$data['uf'], 0, 2)) : null;
		}
		if (array_key_exists('cep', $data)) {
			$this->cep = $data['cep'] !== null ? trim((string)$data['cep']) : null;
		}
		if (array_key_exists('telefone', $data)) {
			$this->telefone = $data['telefone'] !== null ? trim((string)$data['telefone']) : null;
		}
		if (array_key_exists('foto', $data)) {
			$this->foto = $data['foto'] !== null ? trim((string)$data['foto']) : null;
		}
		if (array_key_exists('ativo', $data)) {
			// Normaliza para 'S' ou 'N'
			$valorAtivo = strtoupper((string)$data['ativo']);
			$this->ativo = ($valorAtivo === 'S') ? 'S' : 'N';
		}
		
		return $this;
	}
	
	/**
	 * Cria um Usuario a partir de um array (típico retorno do banco).
	 */
	public static function fromArray(array $data): self {
		$usuario = new self();
		return $usuario->load($data);
	}
	
	/**
	 * Converte o objeto para array compatível com o DB/DAO.
	 * A chave do array é exatamente o nome da coluna.
	 */
	public function toArray(): array {
		return [
				'idUsuario'      => $this->idUsuario,
				'email'          => $this->email,
				'senha'          => $this->senha,
				'idNivelUsuario' => $this->idNivelUsuario ?? 1,
				'nome'           => $this->nome,
				'cpf'            => $this->cpf,
				'endereco'       => $this->endereco,
				'bairro'         => $this->bairro,
				'cidade'         => $this->cidade,
				'uf'             => $this->uf,
				'cep'            => $this->cep,
				'telefone'       => $this->telefone,
				'foto'           => $this->foto,
				'ativo'          => $this->ativo ?? 'N',
		];
	}
	
	// =====================================================================
	// Getters e Setters
	// =====================================================================
	
	public function getIdUsuario(): ?int {
		return $this->idUsuario;
	}
	
	public function setIdUsuario(?int $idUsuario): void {
		$this->idUsuario = $idUsuario;
	}
	
	public function getEmail(): ?string {
		return $this->email;
	}
	
	public function setEmail(?string $email): void {
		$this->email = $email !== null ? trim($email) : null;
	}
	
	/**
	 * Atenção: aqui a senha fica em texto simples.
	 * O hash deve ser tratado no UsuarioDAO.
	 */
	public function getSenha(): ?string {
		return $this->senha;
	}
	
	public function setSenha(?string $senha): void {
		$this->senha = $senha;
	}
	
	public function getIdNivelUsuario(): ?int {
		return $this->idNivelUsuario;
	}
	
	public function setIdNivelUsuario(?int $idNivelUsuario): void {
		// default 1 se vier null
		$this->idNivelUsuario = $idNivelUsuario !== null ? (int)$idNivelUsuario : 1;
	}
	
	public function getNome(): ?string {
		return $this->nome;
	}
	
	public function setNome(?string $nome): void {
		$this->nome = $nome !== null ? trim($nome) : null;
	}
	
	public function getCpf(): ?string {
		return $this->cpf;
	}
	
	public function setCpf(?string $cpf): void {
		$this->cpf = $cpf !== null ? trim($cpf) : null;
	}
	
	public function getEndereco(): ?string {
		return $this->endereco;
	}
	
	public function setEndereco(?string $endereco): void {
		$this->endereco = $endereco !== null ? trim($endereco) : null;
	}
	
	public function getBairro(): ?string {
		return $this->bairro;
	}
	
	public function setBairro(?string $bairro): void {
		$this->bairro = $bairro !== null ? trim($bairro) : null;
	}
	
	public function getCidade(): ?string {
		return $this->cidade;
	}
	
	public function setCidade(?string $cidade): void {
		$this->cidade = $cidade !== null ? trim($cidade) : null;
	}
	
	public function getUf(): ?string {
		return $this->uf;
	}
	
	public function setUf(?string $uf): void {
		$this->uf = $uf !== null ? strtoupper(substr($uf, 0, 2)) : null;
	}
	
	public function getCep(): ?string {
		return $this->cep;
	}
	
	public function setCep(?string $cep): void {
		$this->cep = $cep !== null ? trim($cep) : null;
	}
	
	public function getTelefone(): ?string {
		return $this->telefone;
	}
	
	public function setTelefone(?string $telefone): void {
		$this->telefone = $telefone !== null ? trim($telefone) : null;
	}
	
	public function getFoto(): ?string {
		return $this->foto;
	}
	
	public function setFoto(?string $foto): void {
		$this->foto = $foto !== null ? trim($foto) : null;
	}
	
	public function getAtivo(): ?string {
		return $this->ativo;
	}
	
	public function setAtivo(?string $ativo): void {
		if ($ativo === null) {
			$this->ativo = 'N';
			return;
		}
		
		$ativoUpper = strtoupper($ativo);
		$this->ativo = $ativoUpper === 'S' ? 'S' : 'N';
	}
	
	/** Atalho booleano para facilitar em views e regras de negócio */
	public function isAtivo(): bool {
		return $this->ativo === 'S';
	}
	
	public function setAtivoFlag(bool $ativo): void {
		$this->ativo = $ativo ? 'S' : 'N';
	}
	
	// =====================================================================
	// Regras de negócio auxiliares
	// =====================================================================
	
	/**
	 * 
	 * Facilita lógica de sessão: $_SESSION['isAdmin'] = $usuario->isAdmin();
	 */
	public function isAdmin(): bool { //Considera administrador quando idNivelUsuario === 7.
		return (int)($this->idNivelUsuario ?? 0) === 7;
	}
}
