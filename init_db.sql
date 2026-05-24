CREATE TABLE users(
  id int auto_increment primary key,
  full_name varchar(50) not null,
  username varchar(50) not null,
  password varchar(50) not null,
  role ENUM('admin', 'employee') not null,
  created_at timestamp default current_timestamp
);