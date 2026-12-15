</main>
<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <a class="brand brand-light" href="<?= e(url('index.php')) ?>"><span class="brand-mark">Д</span><?= e(SITE_NAME) ?></a>
            <p class="muted-light">Қазақстан қалаларындағы мейрамханаларға онлайн үстел брондау жүйесі.</p>
        </div>
        <div>
            <h4>Бөлімдер</h4>
            <a href="<?= e(url('restaurants.php')) ?>">Барлық мейрамханалар</a>
            <a href="<?= e(url('my_reservations.php')) ?>">Менің брондарым</a>
            <a href="<?= e(url('register.php')) ?>">Тіркелу</a>
        </div>
        <div>
            <h4>Байланыс</h4>
            <span>info@damdi.kz</span>
            <span>+7 (727) 000-00-00</span>
            <span>Алматы, Қазақстан</span>
        </div>
    </div>
    <div class="container footer-bottom">© <?= date('Y') ?> <?= e(SITE_NAME) ?>. Оқу жобасы: барлық мейрамхана деректері демонстрациялық.</div>
</footer>
<?php if (!empty($needMap)): ?>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<?php endif; ?>
<script src="<?= e(url('assets/js/main.js')) ?>"></script>
</body>
</html>
