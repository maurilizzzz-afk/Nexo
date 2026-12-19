NEXO — PLATAFORMA EDUCATIVA GAMIFICADA
Versão: MVP funcional para PHP + JSON / InfinityFree

O QUE ESTA VERSÃO CONTÉM
- Cadastro, login, logout e sessão PHP.
- Hash de senhas com password_hash/password_verify.
- Proteção CSRF e verificação de Origin nas operações POST.
- Limite inicial de tentativas de login por sessão.
- Armazenamento JSON com bloqueio exclusivo e substituição atômica.
- Três experiências jogáveis: Torre de Desafios (roguelike), Arquivo de Investigação e Escape Room.
- Seleção de área e dificuldade, treinamento sem pontuação, XP e níveis.
- Explicação após cada resposta e Biblioteca de Conhecimento.
- Perfil, desempenho, ranking histórico geral.
- Painel admin com estatísticas e criação/publicação/exclusão de questões.
- Interface responsiva para desktop e celular.

REQUISITOS
- PHP 7.4 ou superior, extensão JSON e sessões habilitadas.
- Apache com mod_rewrite não é necessário; .htaccess usa regras de acesso.
- HTTPS recomendado/necessário para uso público.

INSTALAÇÃO LOCAL
1. Extraia a pasta gameEducativo.
2. Configure o servidor para apontar para essa pasta (ou coloque os arquivos na pasta pública da hospedagem).
3. Garanta permissão de escrita PHP em database/json e database/backups.
4. Abra index.php pelo servidor PHP. Não abra por file://.
5. Acesse api/index.php?action=init para conferir se o PHP responde JSON.

CRIAR O PRIMEIRO ADMINISTRADOR
Execute no terminal, na raiz do projeto:
php src/create_admin.php usuario admin@seudominio.com 'UmaSenhaForteCom12+'
O script só funciona pela CLI e bloqueia execução HTTP. Em hospedagem sem terminal/SSH, gere o usuário localmente com PHP CLI e envie o arquivo database/json/users/users.json por FTP, usando conexão segura. Nunca habilite cadastro público de administrador.

PUBLICAÇÃO NO INFINITYFREE
- Envie os arquivos mantendo a estrutura.
- Confirme a versão PHP no painel da hospedagem.
- Confirme que database/json e database/backups permitem escrita pelo PHP.
- Teste no navegador /database/json/users/users.json: deve retornar 403 ou 404, nunca exibir dados.
- Teste também /config/config.php e /src/bootstrap.php: não devem ser exibidos.
- Se o provedor não respeitar .htaccess, NÃO publique até mover os dados para local não público ou obter proteção equivalente.
- Use HTTPS e configure backup externo periódico baixando os JSON por FTP.

DADOS
- Questões iniciais: database/json/questions/questions.json
- Usuários: database/json/users/users.json
- Tentativas: database/json/learning/attempts.json
- Biblioteca: database/json/learning/library.json

LIMITAÇÕES CONHECIDAS DESTA VERSÃO
Esta entrega é um MVP integrado, não uma plataforma de produção auditada. Os três modos possuem apresentações e progressões próprias, mas compartilham o mecanismo central de questões de múltipla escolha. O modo Investigação ainda não possui editor de dossiês complexos com anexos; o Escape Room ainda não possui salas gráficas com inventário de objetos e puzzles encadeados.
O ranking atual é histórico geral; ligas semanais/mensais, ranking por assunto/modo, temporadas e fechamento automático ainda precisam ser implementados. O painel permite criar, publicar e excluir questões; fluxo completo de revisão, edição visual avançada, auditoria administrativa e moderação ainda precisam evoluir.
O rate limit de login nesta versão é uma proteção inicial por sessão, não substitui limitação persistente por IP/conta. Recomenda-se reforçá-lo antes de abrir cadastro público em grande escala.
Não há garantia de compatibilidade com as regras específicas do InfinityFree até realizar os testes na conta real.

SEGURANÇA
- Nunca coloque credenciais reais no código.
- Nunca remova a proteção de database/ e config/.
- Não compartilhe o arquivo de usuários.
- Use senhas exclusivas e HTTPS.
- Faça backup externo dos JSON.
- O administrador não consegue visualizar senhas em texto puro.


------------------------------------------------------------
PAINEL ADMIN SEPARADO
------------------------------------------------------------
Acesse /admin/login.php
Credenciais iniciais e instruções: ADMIN_INSTALACAO.txt
