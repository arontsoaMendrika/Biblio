```mermaid
erDiagram
    AUTEURS ||--o{ LIVRES : ecrit
    CATEGORIES ||--o{ LIVRES : classe
    ADHERENTS ||--o{ EMPRUNTS : effectue
    LIVRES ||--o{ EMPRUNTS : concerne
    ADHERENTS |o--o| UTILISATEURS : possede
```