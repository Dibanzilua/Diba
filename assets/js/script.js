document.addEventListener('DOMContentLoaded', function() {
    // Validação de formulário de denúncia
    const formDenuncia = document.querySelector('form[action="criar-denuncia.php"]');
    if (formDenuncia) {
        formDenuncia.addEventListener('submit', function(e) {
            const conteudo = document.getElementById('conteudo').value.trim();
            const departamento = document.getElementById('departamento').value;
            
            if (!conteudo || !departamento) {
                e.preventDefault();
                alert('Por favor, preencha todos os campos obrigatórios.');
            }
        });
    }
    
    // Validação de formulário de login
    const formLogin = document.querySelector('form[action="login.php"]');
    if (formLogin) {
        formLogin.addEventListener('submit', function(e) {
            const email = document.getElementById('email').value.trim();
            const senha = document.getElementById('senha').value.trim();
            
            if (!email || !senha) {
                e.preventDefault();
                alert('Por favor, preencha todos os campos.');
            }
        });
    }
    
    // Validação de formulário de cadastro de executivo
    const formExecutivo = document.querySelector('form[action="cadastrar-executivo.php"]');
    if (formExecutivo) {
        formExecutivo.addEventListener('submit', function(e) {
            const senha = document.getElementById('senha').value;
            const confirmarSenha = document.getElementById('confirmar_senha').value;
            
            if (senha !== confirmarSenha) {
                e.preventDefault();
                alert('As senhas não coincidem.');
            }
        });
    }
    
    // Mostrar preview de imagem antes do upload
    const inputImagem = document.getElementById('imagem');
    if (inputImagem) {
        inputImagem.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    const preview = document.getElementById('imagem-preview');
                    if (!preview) {
                        const divPreview = document.createElement('div');
                        divPreview.id = 'imagem-preview';
                        divPreview.className = 'mb-3';
                        divPreview.innerHTML = '<img src="" class="img-thumbnail" style="max-height: 200px;">';
                        inputImagem.parentNode.insertBefore(divPreview, inputImagem.nextSibling);
                    }
                    document.querySelector('#imagem-preview img').src = event.target.result;
                };
                reader.readAsDataURL(file);
            }
        });
    }
});