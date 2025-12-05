<?php
use app\core\DBConnection;
?>


<?php 

$conn = new DBConnection();
$sql =" SELECT * FROM lojinha.usuarios
		WHERE ativo = 'N'
  		AND DATEDIFF(NOW(), dtCadastro) >= 30
  		AND idNivelUsuario = 1
  		AND idUsuario > 0; ";
$conn->execute($sql);


?>