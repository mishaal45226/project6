console.log('script.js loaded');

function navigateToCategory() {
    const dropdown = document.getElementById('category-dropdown');
    console.log('Category selected, value:', dropdown.value);
    if (dropdown.value) {
        console.log('Redirecting to:', dropdown.value);
        window.location.href = dropdown.value;
    } else {
        console.log('No category selected');
    }
}

function addToCart(productId) {
    console.log('addToCart called with productId:', productId);
    fetch('cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'product_id=' + encodeURIComponent(productId) + '&quantity=1'
    })
    .then(response => {
        console.log('Cart response status:', response.status, 'URL:', response.url);
        if (!response.ok) throw new Error('HTTP error ' + response.status);
        return response.json();
    })
    .then(data => {
        console.log('Cart response data:', data);
        if (data.success) {
            console.log('Redirecting to cart.php');
            window.location.href = 'cart.php';
        } else {
            alert('Error adding to cart: ' + (data.message || 'Unknown error'));
        }
    })
    .catch(error => {
        console.error('Cart fetch error:', error);
        alert('Error adding to cart: ' + error.message);
    });
}

function addToWishlist(productId) {
    console.log('addToWishlist called with productId:', productId);
    fetch('wishlist.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'product_id=' + encodeURIComponent(productId)
    })
    .then(response => {
        console.log('Wishlist response status:', response.status, 'URL:', response.url);
        if (!response.ok) throw new Error('HTTP error ' + response.status);
        return response.json();
    })
    .then(data => {
        console.log('Wishlist response data:', data);
        if (data.success) {
            console.log('Redirecting to wishlist.php');
            window.location.href = 'wishlist.php';
        } else {
            alert('Error adding to wishlist: ' + (data.message || 'Unknown error'));
        }
    })
    .catch(error => {
        console.error('Wishlist fetch error:', error);
        alert('Error adding to wishlist: ' + error.message);
    });
}