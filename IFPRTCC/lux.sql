-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 18/11/2025 às 14:48
-- Versão do servidor: 10.4.32-MariaDB
-- Versão do PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `lux`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `ag_agendamento`
--

CREATE TABLE `ag_agendamento` (
  `idAgendamento` int(11) NOT NULL,
  `idPe` int(11) NOT NULL,
  `idTipo` int(11) NOT NULL,
  `data` date NOT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fim` time NOT NULL,
  `fiel_nome` varchar(120) NOT NULL,
  `fiel_contato` varchar(120) DEFAULT NULL,
  `observacao` text DEFAULT NULL,
  `status` enum('agendado','realizado','cancelado') NOT NULL DEFAULT 'agendado',
  `criado_por` int(11) DEFAULT NULL,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `ag_bloqueio`
--

CREATE TABLE `ag_bloqueio` (
  `idBloqueio` int(11) NOT NULL,
  `idPadre` int(11) DEFAULT NULL,
  `data` date NOT NULL,
  `hora_inicio` time DEFAULT NULL,
  `hora_fim` time DEFAULT NULL,
  `motivo` varchar(120) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `ag_disponibilidade_semana`
--

CREATE TABLE `ag_disponibilidade_semana` (
  `idDisp` int(11) NOT NULL,
  `idPadre` int(11) NOT NULL,
  `dia_semana` tinyint(4) NOT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fim` time NOT NULL,
  `intervalo_min` int(11) NOT NULL DEFAULT 15,
  `ativo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `ag_tipo`
--

CREATE TABLE `ag_tipo` (
  `idTipo` int(11) NOT NULL,
  `nome` varchar(80) NOT NULL,
  `duracao_minutos` int(11) NOT NULL DEFAULT 15
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `ag_tipo`
--

INSERT INTO `ag_tipo` (`idTipo`, `nome`, `duracao_minutos`) VALUES
(1, 'Confissão', 15),
(2, 'Direção espiritual', 15),
(3, 'Confissão', 45),
(4, 'Direção espiritual', 45);

-- --------------------------------------------------------

--
-- Estrutura para tabela `funcionario`
--

CREATE TABLE `funcionario` (
  `idFuncionario` int(11) NOT NULL,
  `nomeFunc` varchar(300) NOT NULL,
  `dataNascimentoFunc` date DEFAULT NULL,
  `CPFfunc` varchar(11) NOT NULL,
  `RGfunc` int(9) NOT NULL,
  `sexoFunc` varchar(9) NOT NULL,
  `estadoCivilFunc` varchar(15) NOT NULL,
  `emailFunc` varchar(300) NOT NULL,
  `telefoneFunc` varchar(11) NOT NULL,
  `bairroFunc` varchar(200) NOT NULL,
  `cidadeFunc` varchar(200) NOT NULL,
  `ruaFunc` varchar(200) NOT NULL,
  `numeroFunc` varchar(10) NOT NULL,
  `complemento` varchar(20) NOT NULL,
  `CEPfunc` varchar(8) NOT NULL,
  `senhaFunc` varchar(300) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `movimentacoes`
--

CREATE TABLE `movimentacoes` (
  `id` int(11) NOT NULL,
  `data` date NOT NULL,
  `tipo` enum('entrada','saida') NOT NULL,
  `origem` varchar(100) NOT NULL,
  `categoria` varchar(50) NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `descricao` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `movimentacoes`
--

INSERT INTO `movimentacoes` (`id`, `data`, `tipo`, `origem`, `categoria`, `valor`, `descricao`) VALUES
(5, '2025-10-16', 'saida', 'Fiéis', 'Oferta', -1245.23, 'Feijoada Promocional'),
(6, '2025-10-16', 'entrada', 'Evento', 'Outros', 12825.00, 'Lucro com as Feijoadas e Outros');

-- --------------------------------------------------------

--
-- Estrutura para tabela `padre`
--

CREATE TABLE `padre` (
  `idPe` int(11) NOT NULL,
  `nomePadre` varchar(300) NOT NULL,
  `dataNascimentoPadre` date DEFAULT NULL,
  `CPF` varchar(11) NOT NULL,
  `RG` varchar(9) NOT NULL,
  `telefonePadre` varchar(11) NOT NULL,
  `emailPadre` varchar(150) NOT NULL,
  `dataOrdenacao` date DEFAULT NULL,
  `paroquiaAtual` varchar(200) NOT NULL,
  `disponibilidade` datetime(6) DEFAULT NULL,
  `senhaPadre` varchar(300) NOT NULL,
  `status` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `padre`
--

INSERT INTO `padre` (`idPe`, `nomePadre`, `dataNascimentoPadre`, `CPF`, `RG`, `telefonePadre`, `emailPadre`, `dataOrdenacao`, `paroquiaAtual`, `disponibilidade`, `senhaPadre`, `status`) VALUES
(5, 'Pedro da Silva', '2013-09-17', '13876971969', '122342', '44984615174', 'pedro@gmail.com', '2000-12-12', 'São Paulo Apóstolo', NULL, 'teste123', 1),
(9, 'Lucas Gabriel', '2006-09-12', '13876971969', '000000000', '44984615174', 'lucasgts0001@gmail.com', '2000-02-20', 'São Paulo Apóstolo', NULL, 'aboboras123', 1);

-- --------------------------------------------------------

--
-- Estrutura para tabela `usuario`
--

CREATE TABLE `usuario` (
  `idUsuario` int(11) NOT NULL,
  `email` varchar(150) NOT NULL,
  `nome` varchar(300) NOT NULL,
  `dataNascimento` date NOT NULL DEFAULT current_timestamp(),
  `sexo` text NOT NULL,
  `estadoCivil` varchar(20) NOT NULL,
  `telefone` varchar(11) NOT NULL,
  `batismo` tinyint(1) DEFAULT NULL,
  `crisma` tinyint(1) DEFAULT NULL,
  `primEuc` tinyint(1) DEFAULT NULL,
  `matrimonio` tinyint(1) DEFAULT NULL,
  `ordem` tinyint(1) DEFAULT NULL,
  `pastoraisMovimentos` varchar(500) NOT NULL,
  `dizimista` tinyint(1) NOT NULL,
  `status` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `usuario`
--

INSERT INTO `usuario` (`idUsuario`, `email`, `nome`, `dataNascimento`, `sexo`, `estadoCivil`, `telefone`, `batismo`, `crisma`, `primEuc`, `matrimonio`, `ordem`, `pastoraisMovimentos`, `dizimista`, `status`) VALUES
(33, 'lucasgts0001@gmail.com', 'LUCAS GABRIEL TIMOTEO DOS SANTOS', '2025-11-13', '11', 'Solteiro', '44984615174', 1, 1, 1, 0, 0, 'Coroinhas e MCC', 0, 0),
(35, 'roselgts1979@gmail.com', 'Roseli Candido de Souza Santos', '1979-11-20', 'Feminino', 'Casado(a)', '44984215924', 1, 1, 1, 0, 0, 'MCC', 1, 0);

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `ag_agendamento`
--
ALTER TABLE `ag_agendamento`
  ADD PRIMARY KEY (`idAgendamento`),
  ADD KEY `idx_padre_data` (`idPe`,`data`,`hora_inicio`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `ag_tipo` (`idTipo`),
  ADD KEY `usuario` (`criado_por`);

--
-- Índices de tabela `ag_bloqueio`
--
ALTER TABLE `ag_bloqueio`
  ADD PRIMARY KEY (`idBloqueio`);

--
-- Índices de tabela `ag_disponibilidade_semana`
--
ALTER TABLE `ag_disponibilidade_semana`
  ADD PRIMARY KEY (`idDisp`);

--
-- Índices de tabela `ag_tipo`
--
ALTER TABLE `ag_tipo`
  ADD PRIMARY KEY (`idTipo`);

--
-- Índices de tabela `funcionario`
--
ALTER TABLE `funcionario`
  ADD PRIMARY KEY (`idFuncionario`);

--
-- Índices de tabela `movimentacoes`
--
ALTER TABLE `movimentacoes`
  ADD PRIMARY KEY (`id`);

--
-- Índices de tabela `padre`
--
ALTER TABLE `padre`
  ADD PRIMARY KEY (`idPe`);

--
-- Índices de tabela `usuario`
--
ALTER TABLE `usuario`
  ADD PRIMARY KEY (`idUsuario`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `ag_agendamento`
--
ALTER TABLE `ag_agendamento`
  MODIFY `idAgendamento` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `ag_bloqueio`
--
ALTER TABLE `ag_bloqueio`
  MODIFY `idBloqueio` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `ag_disponibilidade_semana`
--
ALTER TABLE `ag_disponibilidade_semana`
  MODIFY `idDisp` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `ag_tipo`
--
ALTER TABLE `ag_tipo`
  MODIFY `idTipo` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de tabela `funcionario`
--
ALTER TABLE `funcionario`
  MODIFY `idFuncionario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT de tabela `movimentacoes`
--
ALTER TABLE `movimentacoes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de tabela `padre`
--
ALTER TABLE `padre`
  MODIFY `idPe` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de tabela `usuario`
--
ALTER TABLE `usuario`
  MODIFY `idUsuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `ag_agendamento`
--
ALTER TABLE `ag_agendamento`
  ADD CONSTRAINT `ag_tipo` FOREIGN KEY (`idTipo`) REFERENCES `ag_tipo` (`idTipo`),
  ADD CONSTRAINT `padre` FOREIGN KEY (`idPe`) REFERENCES `padre` (`idPe`),
  ADD CONSTRAINT `usuario` FOREIGN KEY (`criado_por`) REFERENCES `usuario` (`idUsuario`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
