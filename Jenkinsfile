pipeline {
    agent any

    stages {
        stage('Checkout Code') {
            steps {
                echo 'Pulling updated branch changes from GitHub...'
            }
        }
        stage('Automated Deploy') {
            steps {
                echo 'Deploying task manager to production container...'
                sh 'cd /var/www/html/task-manager/ && docker compose up -d --build --force-recreate'
            }
        }
    }
}
