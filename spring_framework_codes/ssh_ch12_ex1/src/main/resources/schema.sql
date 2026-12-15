CREATE TABLE IF NOT EXISTS book
(
    id
    BIGINT
    GENERATED
    BY
    DEFAULT AS
    IDENTITY
    PRIMARY
    KEY,
    isbn
    VARCHAR
(
    20
) NOT NULL UNIQUE,
    title VARCHAR
(
    200
) NOT NULL,
    author VARCHAR
(
    150
) NOT NULL,
    available_copies INTEGER NOT NULL CHECK
(
    available_copies
    >=
    0
)
    );
