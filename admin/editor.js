document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('form.editor-form').forEach(form => {
    const editor = form.querySelector('[data-rich-editor]');
    const source = form.querySelector('.rich-editor-source');
    if (!editor || !source) return;

    form.querySelectorAll('[data-command]').forEach(button => {
      button.addEventListener('mousedown', event => event.preventDefault());
      button.addEventListener('click', () => {
        editor.focus();
        const command = button.dataset.command;
        if (command === 'createLink') {
          const url = window.prompt('Enter a link URL (https://, http://, or a page path):');
          if (url) document.execCommand(command, false, url);
          return;
        }
        const value = command === 'formatBlock' && button.dataset.value
          ? `<${button.dataset.value}>`
          : null;
        document.execCommand(command, false, value);
      });
    });

    form.addEventListener('submit', () => {
      source.value = editor.innerHTML;
    });
  });
});
