// middleware/authMiddleware.js
const jwt = require('jsonwebtoken');

function authMiddleware(req, res, next) {
  // Obter o token do cabeçalho da requisição
  const token = req.header('x-auth-token');

  // Verificar se o token existe
  if (!token) {
    return res.status(401).json({ msg: 'Nenhum token, autorização negada' });
  }

  try {
    // Verificar o token usando a chave secreta
    const decoded = jwt.verify(token, process.env.JWT_SECRET);

    // Adicionar o objeto do usuário na requisição para uso posterior
    req.user = decoded.user;
    next();
  } catch (err) {
    res.status(401).json({ msg: 'Token inválido' });
  }
}

module.exports = authMiddleware;