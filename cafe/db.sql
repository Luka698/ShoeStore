-- Active: 1755825162782@@127.0.0.1@3306
CREATE DATABASE cafe_dashboard;

USE cafe_dashboard;

CREATE TABLE revenues (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date DATE NOT NULL,
    amount DECIMAL(10, 2) NOT NULL
);