pipeline {
    agent any
    options { timeout(time: 25, unit: 'MINUTES') }
    environment {
        TEST_REPO = 'https://github.com/DaniaT05/devops-a3-tests.git'
    }
    stages {
        stage('Get commit author') {
            steps {
                script {
                    env.AUTHOR_EMAIL = sh(script: 'git log -1 --format=%ae', returnStdout: true).trim()
                    echo "Commit author: ${env.AUTHOR_EMAIL}"
                }
            }
        }
        stage('Deploy app') {
            steps {
                sh 'docker compose -p a3 down || true'
                sh 'docker compose -p a3 up -d --build'
            }
        }
        stage('Wait for app') {
            steps {
                sh '''
                    for i in $(seq 1 40); do
                        if curl -fs http://localhost:8500 > /dev/null; then
                            echo "App is up"
                            exit 0
                        fi
                        sleep 3
                    done
                    echo "App did not come up"
                    exit 1
                '''
            }
        }
        stage('Fetch tests') {
            steps {
                sh 'rm -rf tests results && mkdir -p results'
                sh 'git clone --depth 1 "$TEST_REPO" tests'
            }
        }
        stage('Selenium tests (Docker)') {
            steps {
                sh 'docker build -t a3-selenium tests'
                script {
                    def rc = sh(returnStatus: true, script: 'docker run --rm --network host --shm-size=256m -e BASE_URL=http://localhost:8500 -v "$WORKSPACE/results:/results" a3-selenium > results/output.txt 2>&1')
                    sh 'cat results/output.txt'
                    if (rc != 0) {
                        unstable('Some Selenium tests failed')
                    }
                }
            }
        }
    }
    post {
        always {
            script {
                if (env.AUTHOR_EMAIL) {
                    def out = fileExists('results/output.txt') ? readFile('results/output.txt') : 'No test output available.'
                    emailext(
                        to: env.AUTHOR_EMAIL,
                        subject: "FA23-BDS-007 Assignment-3 - Build #${env.BUILD_NUMBER} - ${currentBuild.currentResult}",
                        mimeType: 'text/plain',
                        body: "Build: ${env.BUILD_URL}\nResult: ${currentBuild.currentResult}\nApp: http://13.206.20.223:8500\n\nSelenium test output:\n\n${out}",
                        attachmentsPattern: 'results/report.xml'
                    )
                }
            }
        }
    }
}