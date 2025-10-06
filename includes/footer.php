    </main>

    <!-- フッター -->
    <footer class="bg-dark text-light mt-5 py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5><i class="fas fa-graduation-cap me-2"></i><?php echo APP_NAME; ?></h5>
                    <p class="mb-0">キャリアコンサルタント実技練習マッチングプラットフォーム</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">
                        <small>&copy; 2025 <?php echo APP_NAME; ?>. All rights reserved.</small>
                    </p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- カスタムJS -->
    <script src="assets/js/main.js"></script>
    
    <?php if (isset($customJS)) echo $customJS; ?>
</body>
</html>