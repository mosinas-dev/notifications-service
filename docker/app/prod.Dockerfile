FROM ubuntu:latest
LABEL authors="aleksandrmosin"

ENTRYPOINT ["top", "-b"]