#include <openssl/ssl.h>
#include <openssl/x509_vfy.h>
#include <arpa/inet.h>
#include <sys/socket.h>
#include <sys/time.h>
#include <unistd.h>
#include <stdio.h>
#include <string.h>

int main(int argc, char **argv) {
    if (argc != 4) return 2;
    SSL_CTX *ctx = SSL_CTX_new(TLS_client_method());
    if (!ctx) return 3;
    int version = !strcmp(argv[1], "TLSv1.3") ? TLS1_3_VERSION : TLS1_2_VERSION;
    if (!SSL_CTX_set_min_proto_version(ctx, version) || !SSL_CTX_set_max_proto_version(ctx, version)) return 3;
    SSL_CTX_set_verify(ctx, SSL_VERIFY_PEER, NULL);
    if (!strcmp(argv[3], "trusted")) {
        if (SSL_CTX_load_verify_locations(ctx, "/opt/nusanet-lab/vs021/public/ca.crt", NULL) != 1) return 3;
    } else {
        SSL_CTX_set_default_verify_paths(ctx);
    }
    int fd = socket(AF_INET, SOCK_STREAM, 0);
    struct timeval timeout = {5, 0};
    setsockopt(fd, SOL_SOCKET, SO_RCVTIMEO, &timeout, sizeof(timeout));
    setsockopt(fd, SOL_SOCKET, SO_SNDTIMEO, &timeout, sizeof(timeout));
    struct sockaddr_in peer = {0};
    peer.sin_family = AF_INET;
    peer.sin_port = htons(24445);
    inet_pton(AF_INET, "127.0.0.1", &peer.sin_addr);
    if (connect(fd, (struct sockaddr *)&peer, sizeof(peer)) != 0) return 4;
    SSL *ssl = SSL_new(ctx);
    if (!ssl || SSL_set_fd(ssl, fd) != 1 || SSL_set1_host(ssl, argv[2]) != 1 || SSL_set_tlsext_host_name(ssl, "nn-gateway.lab.test") != 1) return 3;
    int connected = SSL_connect(ssl) == 1;
    long verify = SSL_get_verify_result(ssl);
    int http = 0;
    if (connected) {
        char response[512] = {0};
        const char *request = "GET / HTTP/1.1\r\nHost: nn-gateway.lab.test\r\nConnection: close\r\n\r\n";
        if (SSL_write(ssl, request, strlen(request)) > 0 && SSL_read(ssl, response, sizeof(response)-1) > 0) http = !strncmp(response, "HTTP/1.", 7);
    }
    printf("{\"connected\":%s,\"verify_result\":%ld,\"http_response\":%s,\"version\":\"%s\"}\n", connected?"true":"false", verify, http?"true":"false", connected?SSL_get_version(ssl):"");
    SSL_free(ssl);
    SSL_CTX_free(ctx);
    close(fd);
    return connected ? 0 : 1;
}
