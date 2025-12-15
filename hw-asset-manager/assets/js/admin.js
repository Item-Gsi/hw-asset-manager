document.addEventListener('DOMContentLoaded', function () {
	let frame;

	document.querySelectorAll('.hwam-media').forEach(function (button) {
		button.addEventListener('click', function (e) {
			e.preventDefault();

			const target = button.getAttribute('data-target');
			const list = button.nextElementSibling;

			if (frame) {
				frame.open();
				return;
			}

			frame = wp.media({
				title: 'Seleziona file',
				button: {
					text: 'Usa file'
				},
				multiple: true
			});

			frame.on('select', function () {
				const selection = frame.state().get('selection');

				selection.each(function (attachment) {
					const id = attachment.id;

					const input = document.createElement('input');
					input.type = 'hidden';
					input.name = target + '[]';
					input.value = id;

					list.appendChild(input);
					list.appendChild(document.createTextNode(attachment.get('filename')));
					list.appendChild(document.createElement('br'));
				});
			});

			frame.open();
		});
	});
});
