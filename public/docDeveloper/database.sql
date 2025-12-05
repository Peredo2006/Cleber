
CREATE TABLE `nivelUsuarios` (
  `idNivelUsuario` int(11) NOT NULL AUTO_INCREMENT,
  `nivel` varchar(20) DEFAULT NULL COMMENT '{''Cliente '', ''Funcionário'', ''Caixa '', ''Financeiro '', ''Gerente '', ''Diretor'', ''Administrador''}',
  PRIMARY KEY (`idNivelUsuario`)
);

INSERT INTO nivelUsuarios VALUES (1,'Cliente'),(2,'Funcionário'),(3,'Caixa'),(4,'Financeiro'),(5,'Gerente'),(6,'Diretor'),(7,'Administrador');

CREATE TABLE `usuarios` (
  `idUsuario` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(100) DEFAULT NULL,
  `senha` varchar(255) NOT NULL,
  `idNivelUsuario` int(11) DEFAULT 1,
  `nome` varchar(50) DEFAULT NULL,
  `cpf` varchar(14) DEFAULT NULL,
  `endereco` varchar(50) DEFAULT NULL,
  `bairro` varchar(30) DEFAULT NULL,
  `cidade` varchar(50) DEFAULT NULL,
  `uf` varchar(2) DEFAULT NULL,
  `cep` varchar(9) DEFAULT NULL,
  `telefone` varchar(15) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `ativo` varchar(1) DEFAULT 'N',
  PRIMARY KEY (`idUsuario`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `cpf` (`cpf`),
  KEY `idNivelUsuario` (`idNivelUsuario`),
  CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`idNivelUsuario`) REFERENCES `nivelUsuarios` (`idNivelUsuario`)
);

CREATE TABLE `uploadedFiles` (
  `idFile`     int(11) NOT NULL AUTO_INCREMENT,
  `filename`   varchar(128) NOT NULL,     -- Nome único gerado
  `extension`  varchar(12)  DEFAULT NULL, -- Nova coluna
  `ownerId`    int(11) DEFAULT NULL,
  `groupId`    int(11) DEFAULT NULL,
  `permOwner`  tinyint(4) NOT NULL DEFAULT 7,
  `permGroup`  tinyint(4) NOT NULL DEFAULT 7,
  `permOthers` tinyint(4) NOT NULL DEFAULT 7,
  `path`       varchar(255) NOT NULL,     -- caminho/arquivo base64 salvo
  `mimeType`   varchar(100) DEFAULT NULL,
  `sizeBytes`  int(10) unsigned DEFAULT NULL,
  `createdAt`  datetime NOT NULL DEFAULT current_timestamp(),
  `updatedAt`  datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`idFile`),

  KEY `idx_filename` (`filename`),
  KEY `idx_extension` (`extension`),
  KEY `idx_owner` (`ownerId`),
  KEY `idx_group` (`groupId`),
  KEY `idx_path` (`path`)
);
