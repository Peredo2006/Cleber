/* 
	Objetivo converter arquivos selecionados em inputs type="file" para Base64 utilizando atributos data-base64 e data-mime.
	Licença:	Creative Commons BY-SA
	Autor: 		Professor Drº Cleber S. Oliveira 
	Data:		29/09/2025
*/


document.addEventListener("DOMContentLoaded", function() {
	const inputs = document.querySelectorAll(".file2Base64");

	inputs.forEach(function(input) {
		input.addEventListener("change", function(event) {
			const file = event.target.files[0];
			if (!file) return;

			const reader = new FileReader();
			reader.onload = function(e) {
				const base64 = e.target.result;
				input.setAttribute("data-base64", base64);
				input.setAttribute("data-mime", file.type);

				const customEvent = new CustomEvent("base64-ready", {
					detail: { base64, mime: file.type },
				});
				input.dispatchEvent(customEvent);
			};
			reader.readAsDataURL(file);
		});
	});
});




/*
Exemplo de uso:

document.querySelector(".file2Base64").addEventListener("base64-ready", function(e) {
	const input = e.target;
	const base64 = input.dataset.base64 || e.detail.base64;
	const mime = input.dataset.mime || e.detail.mime;

	console.log("Confirmado Base64:", base64.slice(0, 50) + "...");
	console.log("Confirmado MIME:", mime);
});

*/ 