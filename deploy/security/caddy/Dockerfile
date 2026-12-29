FROM golang:1.27.5-alpine AS builder
RUN apk add --no-cache git ca-certificates
WORKDIR /src
RUN git clone --depth 1 --branch v2.11.9 https://github.com/caddyserver/caddy.git .
RUN go get github.com/klauspost/compress@v1.21.0 golang.org/x/net@v0.64.0 github.com/go-jose/go-jose/v4@v4.1.9 github.com/smallstep/certificates@v0.31.0 go.step.sm/crypto@v0.96.1
RUN go mod tidy && go mod verify
RUN CGO_ENABLED=0 go build -trimpath -tags=nobadger,nomysql,nopgx -o /out/caddy ./cmd/caddy
FROM caddy:2.11.9-alpine
RUN apk upgrade --no-cache
COPY --from=builder /out/caddy /usr/bin/caddy
RUN caddy version && caddy build-info
