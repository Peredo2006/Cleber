<!DOCTYPE html>
<html lang="ptbr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>    
    <title>Requisição HTTP com AJAX e jQuery</title>
    <style>
        table, th, td {
            border: 1px solid black;
            border-collapse: collapse;
        }
        th, td {
            padding: 5px;
            text-align: left;
        }
        #jsonData {
            width: 100%;
            height: 100px;
        }
        #responseArea {
            white-space: pre-wrap; /* Mantém a formatação da resposta */
        }
    </style>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>

<div class="container" style="background-color: rgba(220,220,220,0.9);">
    <div class="row">
    	<div class="col-12">
    		<h2>HTTP Request</h2>
    	</div>
    </div>
    <div class="row">
		<div class="col-12">
            <div class="input-group">
            	<span class="input-group-text">URL</span>
            	<input type="text" id="url" name="url" class="form-control" placeholder="URL Request" title="Insira a URL para a qual a requisição será enviada">
			</div>
		</div>
	</div>
    <div class="row">
    	<div class="col-12">
    		<h2>Parâmetros</h2>
    	</div>
    </div>	
	<div class="row" title="Parâmetros Enviados no HTTP Request">
		<div class="col-6">
			<button id="addRow"  class="btn btn-success">Adicionar Parâmetro</button>
			<div id="tableData">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Value</th>
                            <th>Remove</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><input type="text" class="form-control" name="paramName1"></td>
                            <td><input type="text" class="form-control" name="paramValue1"></td>
                            <td><button type="button" class="btnRemoveLine btn btn-danger">Remove</button></td>
                        </tr>
                    </tbody>
                </table>
            </div>
		</div>
		<div class="col-6">
			<h5>JSON Data</h5>
			<textarea id="jsonData"  class="form-control"></textarea>
		</div>
	</div>
    <div class="row">
    	<div class="col-12">
    		<h2>Request Data </h2>
 			<div id="requestDataArea"  class="form-control alert alert-secondary mt-3" 
 					style="background-color: rgb(255,255,255); overflow: auto;">
                    
			</div>
    	</div>
    </div>	
	<div class="row">
		<div class="col-4">
            <div class="input-group">
            	<span class="input-group-text">Método</span>
            	    <select id="method" class="form-select" name="method" title="Selecione o método HTTP para a requisição">
 					    <option value="GET">GET</option>
                        <option value="POST">POST</option>
                        <option value="PUT">PUT</option>
                        <option value="DELETE">DELETE</option>
                    </select>
        			<button id="sendRequest" class="btn btn-primary" title="Clique para enviar a requisição">Enviar Requisição</button>
          	</div> 
		</div>
		<div class="col-8"></div>
	</div>
	<br>
    <div class="row">
    	<div class="col-12">
    		<h2>Http Response</h2>
 			<pre id="responseArea"  class="form-control alert alert-secondary  class="form-control"mt-3" 
 					style="background-color: rgb(255,255,255); overflow: auto;">
                    <!-- Resposta da requisição será exibida aqui -->
			</pre>
    	</div>
    </div>	
    
</div>    




<script>
    function updateJsonData() {
        var data = {};
        $('#tableData tbody tr').each(function() {
            var name = $(this).find('td input[name^="paramName"]').val();
            var value = $(this).find('td input[name^="paramValue"]').val();
            if (name) data[name] = value;
        });
        $('#jsonData').val(JSON.stringify(data, null, 2));
        $('#requestDataArea').html ( $('#url').val()+"?"+
    		Object.keys(data).map(key => 
    	        `${encodeURIComponent(key)}=${encodeURIComponent(data[key])}`
    	    ).join('&')
       );
    }

    function updateTableFromJson() {
        var data = JSON.parse($('#jsonData').val());
        var tbody = $('#tableData tbody');
        tbody.empty();
        $.each(data, function(name, value) {
            var rowCount = tbody.children().length + 1;
            tbody.append('<tr><td><input type="text" class="form-control" name="paramName' + rowCount + '" value="' + name + '"></td><td><input type="text" name="paramValue' + rowCount + '" value="' + value + '"></td><td><button type="button" class="btnRemoveLine">Remove</button></td></tr>');
        });
    }

    $(document).ready(function() {
        // Atualiza o JSON quando a tabela muda
        $('#tableData').on('input', 'input', updateJsonData);
        $('#tableData').on('click', '.btnRemoveLine', function() {
            $(this).closest('tr').remove();
            updateJsonData();
        });

        $('#url').on("blur", function( event ){
    		$('#requestDataArea').html ( $('#url').val()+"?");
        });

        
        
        // Atualiza a tabela quando o JSON muda
        $('#jsonData').on('input', updateTableFromJson);

        // Adiciona uma nova linha na tabela
        $('#addRow').click(function() {
            var rowCount = $('#tableData tbody tr').length + 1;
            $('#tableData tbody').append('<tr><td><input type="text" class="form-control" name="paramName' + rowCount + '"></td><td><input type="text" class="form-control" name="paramValue' + rowCount + '"></td><td><button type="button" class="btnRemoveLine btn btn-danger">Remove</button></td></tr>');
            updateJsonData();
        });

        $(document).on('click', '.btnRemoveLine', function() {
            $(this).closest('tr').remove();
        });

        $('#sendRequest').click(function() {
            var url = $('#url').val();
            var method = $('#method').val();
            var data = {};

            $('#tableData tbody tr').each(function() {
                var name = $(this).find('td input[name^="paramName"]').val();
                var value = $(this).find('td input[name^="paramValue"]').val();
                if (name) data[name] = value;
            });

            $('#jsonData').val(JSON.stringify(data, null, 2));

            $.ajax({
                url: url,
                method: method,
                data: data,
                success: function(response) {
                    response = JSON.stringify(response, null, 2).replace(/\\n/g, "\n").replace(/\\t/g, "\t").replace('\"', '"').slice(1, -1);
                    $('#responseArea').text(response);
                },
                error: function(xhr, status, error) {
                    $('#responseArea').text("Erro na requisição: " + error);
                }
            });
        });
    });
</script>
<footer style="text-align: center; padding: 20px; margin-top: 30px; border-top: 1px solid #ccc;">
    <p>ZaitTinyFrameworkPHP - HttpRequestTester</p>
    <p>Autor: Profº Msc Cleber Oliveira</p> 
    <p>Desenvolvedores: Profº Msc Cleber Oliveira, Luís Fernando S. Melo </p>
	<p><a href="https://cleberoliveira.info" target="_blank">https://cleberoliveira.info</a></p>
</footer>
</body>
</html>
