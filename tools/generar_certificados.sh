#!/usr/bin/env bash
# Certificados para HTTPS entre nodos. Se guardan en certs/ (no se sube a Git).
#   En el SERVIDOR:  bash tools/generar_certificados.sh servidor 192.168.1.10
#   En el CLIENTE:   bash tools/generar_certificados.sh cliente 192.168.1.20
#                    y copiar certs/ca.pem desde el servidor (es público).
set -euo pipefail
export MSYS_NO_PATHCONV=1
nodo=${1:?servidor o cliente}
ip=${2:?IP de esta computadora}
mkdir -p certs
cd certs

if [ "$nodo" = servidor ]; then
    openssl req -x509 -newkey rsa:2048 -nodes -days 365 -subj "/CN=FORJA CA" -keyout ca.key -out ca.pem \
        -addext "basicConstraints=critical,CA:TRUE" -addext "keyUsage=critical,keyCertSign,cRLSign"
    openssl req -newkey rsa:2048 -nodes -subj "/CN=forja-servidor" -keyout servidor.key -out servidor.csr
    printf 'subjectAltName=IP:%s,IP:127.0.0.1,DNS:localhost,DNS:servidor\nbasicConstraints=CA:FALSE\nkeyUsage=critical,digitalSignature,keyEncipherment\nextendedKeyUsage=serverAuth\nauthorityKeyIdentifier=keyid\nsubjectKeyIdentifier=hash\n' "$ip" > servidor.ext
    openssl x509 -req -in servidor.csr -CA ca.pem -CAkey ca.key -CAcreateserial -days 365 \
        -extfile servidor.ext -out servidor.pem
    rm servidor.csr servidor.ext
else
    openssl req -x509 -newkey rsa:2048 -nodes -days 365 -subj "/CN=forja-cliente" -keyout cliente.key -out cliente.pem \
        -addext "subjectAltName=IP:$ip,IP:127.0.0.1,DNS:localhost"
    chmod 644 cliente.key
fi
echo "Certificados de $nodo listos en certs/"
