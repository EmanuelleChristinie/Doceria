# Doce Encomenda / Sabor de Casa API

API REST desenvolvida em **Python (FastAPI)** integrada ao banco de dados **MySQL** do sistema **Doce Encomenda**, aplicando práticas de **Integração Contínua (CI)**, **Entrega Contínua (CD)**, **conteinerização com Docker** e **DevSecOps**.

---

## Integrantes do Grupo
- **Emanuelle Christinie R. de Oliveira**
- **Thamires Mendonça**
- **Júlia Marques**

---

## Visão Geral e Arquitetura Híbrida
O projeto evolui o catálogo web original do **Doce Encomenda** (construído em PHP e MySQL) adicionando uma camada de **API REST em Python com FastAPI** conectada ao mesmo banco de dados (`doceria`). Essa arquitetura separa as regras de negócio da camada web, permitindo validação automatizada via `pytest`, logs estruturados, verificação de vulnerabilidades e empacotamento reproduzível em containers Docker.

### Estrutura de Pastas
```text
doceria/
├── .github/
│   └── workflows/
│       └── ci-cd.yml          # Pipeline automatizado de CI/CD e segurança (GitHub Actions)
├── api/
│   ├── __init__.py
│   ├── database.py            # Conexão com MySQL via variáveis de ambiente
│   ├── main.py                # Rotas FastAPI, schemas Pydantic, logs e endpoint /health
│   └── regras.py              # Regras de negócio (descontos, frete, prazos e status)
├── tests/
│   └── test_regras_e_api.py   # Suíte de 8 testes automatizados com Pytest
├── .env.example               # Modelo de configuração sem exposição de senhas
├── banco.sql                  # Script de criação e carga inicial do banco MySQL
├── docker-compose.yml         # Orquestração da API + MySQL conteinerizados
├── Dockerfile                 # Imagem Docker da API com usuário não-root e healthcheck
├── requirements.txt           # Dependências Python fixadas
└── README.md                  # Documentação técnica do projeto