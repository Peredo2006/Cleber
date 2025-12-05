/* 
	Objetivo converter arquivos selecionados em inputs type="file" para Base64 utilizando atributos data-base64 e data-mime.
	Licença:	Creative Commons BY-SA
	Autor: 		Professor Drº Cleber S. Oliveira 
	Data:		29/09/2025
	Dependência: jQuery
*/

$(document).ready(function() {
	$(".file2Base64").on("change", function() {
		const input = $(this);
		const file = this.files[0];

		if (file) {
			const reader = new FileReader();
			reader.onload = function(e) {
				const base64 = e.target.result;
				input.attr("data-base64", base64);
				input.attr("data-mime", file.type);
				input.trigger("base64-ready", { base64, mime: file.type });
			};
			reader.readAsDataURL(file);
		}
	});
});


/*
Exemplo de uso:

$(".file2Base64").on("base64-ready", function(e, data) {
	console.log("MIME:", 	data.mime	);
	console.log("Base64:", 	data.base64	);
});
*/
