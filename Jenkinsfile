pipeline {
    agent any

    options {
        timestamps()
        buildDiscarder(logRotator(numToKeepStr: '10'))
        disableConcurrentBuilds()
    }

    parameters {
        string(name: 'GIT_REPO', defaultValue: 'https://github.com/prem21kumars/icecream.git', description: 'Git repository URL')
        string(name: 'GIT_BRANCH', defaultValue: 'main', description: 'Git branch to deploy')
        choice(
            name: 'DEPLOY_MODE',
            choices: ['docker-local', 'docker-ssh'],
            description: 'docker-local: deploy on Jenkins host; docker-ssh: deploy to remote server via SSH'
        )
        string(name: 'REMOTE_HOST', defaultValue: '31.220.77.166', description: 'Remote server IP or hostname (for docker-ssh)')
        string(name: 'REMOTE_USER', defaultValue: 'root', description: 'SSH user on remote server')
        string(name: 'REMOTE_DIR', defaultValue: '/opt/icecream-backend', description: 'Target directory on remote server')
        string(name: 'APP_PORT', defaultValue: '8003', description: 'Exposed Nginx HTTP port')

        // Database settings from config/database.php
        string(name: 'DB_HOST', defaultValue: '31.220.77.166', description: 'MySQL host (use "mysql" for local-db profile)')
        string(name: 'DB_PORT', defaultValue: '3306', description: 'MySQL port')
        string(name: 'DB_NAME', defaultValue: 'icecream', description: 'MySQL database name')
        string(name: 'DB_USER', defaultValue: 'dbadmin', description: 'MySQL username')
        password(name: 'DB_PASS', defaultValue: 'ChooseANewStrongPassword_2026!', description: 'MySQL password')
    }

    environment {
        APP_NAME    = 'icecream-backend'
        IMAGE_TAG   = "${env.BUILD_NUMBER}"
        SSH_CRED_ID = 'deploy-ssh-key' // Jenkins SSH Username with private key credential ID (for docker-ssh)
    }

    stages {
        stage('Checkout') {
            steps {
                git branch: params.GIT_BRANCH, url: params.GIT_REPO
            }
        }

        stage('PHP Syntax Lint') {
            steps {
                sh '''
                    docker run --rm -v "$PWD:/app" -w /app php:8.2-cli-alpine \
                    sh -c 'find . -name "*.php" -not -path "./vendor/*" -print0 | xargs -0 -n1 php -l'
                '''
            }
        }

        stage('Build Docker Image') {
            steps {
                sh "docker build -t ${APP_NAME}:${IMAGE_TAG} -t ${APP_NAME}:latest ."
                sh "docker build -f deploy/nginx/Dockerfile -t icecream-nginx:${IMAGE_TAG} -t icecream-nginx:latest ."
            }
        }

        stage('Generate .env') {
            steps {
                withEnv([
                    "ENV_APP_PORT=${params.APP_PORT}",
                    "ENV_DB_HOST=${params.DB_HOST}",
                    "ENV_DB_PORT=${params.DB_PORT}",
                    "ENV_DB_NAME=${params.DB_NAME}",
                    "ENV_DB_USER=${params.DB_USER}",
                    "ENV_DB_PASS=${params.DB_PASS}"
                ]) {
                    sh '''
                        cat > .env <<EOF
APP_PORT=$ENV_APP_PORT
DB_HOST=$ENV_DB_HOST
DB_PORT=$ENV_DB_PORT
DB_NAME=$ENV_DB_NAME
DB_USER=$ENV_DB_USER
DB_PASS=$ENV_DB_PASS
EOF
                    '''
                }
            }
        }

        stage('Deploy') {
            steps {
                script {
                    if (params.DEPLOY_MODE == 'docker-local') {
                        sh """
                            if docker compose version >/dev/null 2>&1; then
                                docker compose down --remove-orphans || true
                                docker compose up -d --build
                            elif command -v docker-compose >/dev/null 2>&1; then
                                docker-compose down --remove-orphans || true
                                docker-compose up -d --build
                            else
                                echo "Docker Compose not installed; deploying directly with docker CLI..."
                                docker network create icecream-net || true
                                docker rm -f icecream-backend icecream-nginx || true
                                docker run -d \
                                    --name icecream-backend \
                                    --network-alias app \
                                    --restart unless-stopped \
                                    --network icecream-net \
                                    --env-file .env \
                                    ${APP_NAME}:${IMAGE_TAG}
                                docker run -d \
                                    --name icecream-nginx \
                                    --restart unless-stopped \
                                    --network icecream-net \
                                    -p ${params.APP_PORT}:80 \
                                    icecream-nginx:${IMAGE_TAG}
                            fi
                        """
                    } else {
                        sshagent(credentials: [SSH_CRED_ID]) {
                            sh """
                                ssh -o StrictHostKeyChecking=no ${params.REMOTE_USER}@${params.REMOTE_HOST} "mkdir -p ${params.REMOTE_DIR}"
                                rsync -avz --delete \
                                    --exclude '.git' \
                                    --exclude 'logs/*.log' \
                                    --exclude 'uploads/*' \
                                    ./ ${params.REMOTE_USER}@${params.REMOTE_HOST}:${params.REMOTE_DIR}/
                                ssh -o StrictHostKeyChecking=no ${params.REMOTE_USER}@${params.REMOTE_HOST} "
                                    cd ${params.REMOTE_DIR} && \
                                    docker compose down --remove-orphans || true && \
                                    docker compose up -d --build
                                "
                            """
                        }
                    }
                }
            }
        }

        stage('Health Check') {
            steps {
                script {
                    def targetHost = (params.DEPLOY_MODE == 'docker-local') ? 'localhost' : params.REMOTE_HOST
                    sh """
                        echo "Waiting for API on port ${params.APP_PORT}..."
                        for i in \$(seq 1 15); do
                            if [ "${params.DEPLOY_MODE}" = "docker-local" ] && docker network inspect icecream-net >/dev/null 2>&1; then
                                if docker run --rm --network icecream-net curlimages/curl:8.7.1 -fsS "http://icecream-nginx/api" | grep -q '"status":"ONLINE"'; then
                                    echo "Health check passed! External URL: http://${params.REMOTE_HOST}:${params.APP_PORT}/api"
                                    exit 0
                                fi
                            elif curl -fsS "http://${targetHost}:${params.APP_PORT}/api" | grep -q '"status":"ONLINE"'; then
                                echo "Health check passed!"
                                exit 0
                            fi
                            sleep 2
                        done
                        echo "Health check failed!"
                        docker ps -a --filter "name=icecream-" || true
                        docker logs --tail 30 icecream-nginx || true
                        docker logs --tail 30 icecream-backend || true
                        exit 1
                    """
                }
            }
        }
    }

    post {
        always {
            sh 'rm -f .env || true'
            sh 'docker image prune -f || true'
        }
        success {
            echo "Deployment #${env.BUILD_NUMBER} succeeded."
        }
        failure {
            echo "Deployment #${env.BUILD_NUMBER} failed. Check console logs."
        }
    }
}
