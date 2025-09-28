-- Create Database
CREATE DATABASE IF NOT EXISTS clothing_ecommerce;
USE clothing_ecommerce;

-- Users Table
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL
);

-- Categories Table
CREATE TABLE categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products Table
CREATE TABLE products (
    product_id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    image VARCHAR(255),
    stock INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(category_id)
);

-- Cart Table
CREATE TABLE cart (
    cart_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
);

-- Wishlist Table
CREATE TABLE wishlist (
    wishlist_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
);

-- Addresses Table
CREATE TABLE addresses (
    address_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    address_line1 VARCHAR(255) NOT NULL,
    address_line2 VARCHAR(255),
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    postal_code VARCHAR(20) NOT NULL,
    country VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Orders Table (Without payment_id foreign key initially)
CREATE TABLE orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    address_id INT NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    status ENUM('pending', 'completed', 'cancelled') DEFAULT 'pending',
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    payment_id INT,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (address_id) REFERENCES addresses(address_id)
) ENGINE=InnoDB;

-- Payments Table (Without order_id foreign key initially)
CREATE TABLE payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    user_id INT NOT NULL,
    payment_method ENUM('bank_account', 'easypaisa', 'jazzcash', 'cod') NOT NULL,
    transaction_id VARCHAR(100),
    amount DECIMAL(10, 2) NOT NULL,
    status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Add foreign key from payments to orders
ALTER TABLE payments
ADD CONSTRAINT fk_payments_order_id
FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE;

-- Add foreign key from orders to payments
ALTER TABLE orders
ADD CONSTRAINT fk_orders_payment_id
FOREIGN KEY (payment_id) REFERENCES payments(payment_id) ON DELETE SET NULL;

-- Order Items Table
CREATE TABLE order_items (
    order_item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT,
    product_id INT,
    quantity INT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(order_id),
    FOREIGN KEY (product_id) REFERENCES products(product_id)
);

-- Insert Sample Admin
INSERT INTO users (user_id, username, password, email, role, name, phone) VALUES 
(NULL, 'Mishaal Hasan', '$2y$10$T535S4r07/VWuO.DmYJuCu.jebss4WFgdukS.J34IDpI88qd1MXO.', 'mishaalhassan34@gmail.com', 'admin', 'Mishaal Hasan', '123-456-7890');

-- Insert Sample User
INSERT INTO users (user_id, username, password, email, role, name, phone) VALUES 
(NULL, 'testuser', '$2y$10$T535S4r07/VWuO.DmYJuCu.jebss4WFgdukS.J34IDpI88qd1MXO.', 'testuser25@gmail.com', 'user', 'Test User', '987-654-3210');

-- Insert Sample Categories
INSERT INTO categories (category_id, name, description) VALUES
(1, 'Party Wear', 'Elegant and eye-catching party wear designed to turn heads—featuring glamorous silhouettes, shimmering details, and confident styles for every celebration.'),
(2, 'Floral Dress' , 'Chic and charming floral dresses perfect for every occasion, blending soft patterns with effortless grace for a fresh, feminine look.');

-- Insert Sample Products
INSERT INTO products (product_id, category_id, name, description, price, image, stock) VALUES
(1, 1, 'Midnight Elegance Off-Shoulder Dress', 'Step into timeless sophistication with the Midnight Elegance Off-Shoulder Dress. This striking royal blue ensemble features a flattering A-line silhouette and a ruffled off-shoulder neckline that exudes charm and grace. Crafted from a smooth satin-like fabric, it hugs the waist perfectly and flares into a playful, knee-length skirt. Whether it is a garden party, prom, or evening celebration, this dress promises to make you the center of attention with its blend of youthful charm and refined glamour.', 30.99, 'partywear1.jpg', 100),
(2, 1, 'Bordeaux Shine Sequin Dress', 'Turn heads in the Bordeaux Shine Sequin Dress — a glamorous, sleeveless midi-length gown that radiates elegance and confidence. Featuring a deep burgundy hue with all-over glossy sequins, this dress hugs the silhouette while offering a sophisticated high neckline and an alluring side slit for added movement. The tie-detail on the shoulder adds a subtle touch of playfulness, while the open arms and sleek fit make it ideal for upscale evenings, cocktail parties, or festive occasions. Pair it with strappy heels and bold makeup for a complete statement look.', 29.99, 'partywear2.jpg', 100),
(3, 1, ' Wild Elegance Leopard Slip Dress', 'Unleash your inner femme fatale with the Wild Elegance Leopard Slip Dress — a sultry, full-length slip dress that exudes confidence and allure. Designed with a classic leopard print, this dress features delicate spaghetti straps, a soft cowl neckline, and a figure-skimming silhouette that flows effortlessly with every step. Perfect for late-night events, upscale dinners, or girls night out, it pairs beautifully with minimalist heels and a clutch for a bold, fashion-forward ensemble. The epitome of modern glamour with a wild twist.', 39.99, 'partywear3.jpg', 40),
(4, 1, 'Amethyst Twilight Strapless Gown', 'Step into the spotlight with the Amethyst Twilight Strapless Gown — a dazzling masterpiece designed to make a statement. This form-fitting, floor-length gown features a radiant deep purple hue adorned with shimmering embellishments that catch the light with every move. The strapless neckline exudes elegance, while the cascading diagonal ruffle layers add dynamic texture and movement to the silhouette. Sophisticated yet bold, this gown is perfect for galas, red carpet events, or formal evenings where glamour takes center stage. Pair with minimal jewelry and sleek heels to let the dress shine on its own.', 32.99, 'partywear4.jpg', 20),
(5, 1, ' Celestial Grace Embellished Gown', 'Indulge in pure opulence with the Celestial Grace Embellished Gown — a couture-level masterpiece designed for the most glamorous of occasions. This form-fitting nude illusion gown is exquisitely adorned with intricate silver beadwork and crystal embellishments that mimic the sparkle of a starlit sky. Featuring a halter neckline with elegant crisscross straps and a dramatic train, it commands attention from every angle. The voluminous satin wrap sleeves and shimmering clutch elevate the look to red carpet perfection. Ideal for galas, high-fashion events, or elite soirées, this gown is the embodiment of elegance and luxury.', 28.99, 'partywear5.jpg', 100),
(6, 1, 'Midnight Sapphire Mermaid Gown', 'Evoke timeless allure in the Midnight Sapphire Mermaid Gown — a captivating strapless masterpiece designed to celebrate your curves. Crafted in a rich, deep blue hue, this gown features a structured bodice with a daring plunge neckline and intricate ruching that sculpts the figure. Delicate illusion panels elongate the silhouette, while the skirt flares into a glittering mermaid hem adorned with shimmering embellishments that catch the light like ocean waves under moonlight. Perfect for black-tie events, galas, or high-fashion evenings, this gown is pure sophistication with a bold edge.', 35.99, 'partywear6.jpg', 15),
(7, 1, 'Crimson Red Galaxy Gown', 'Drape yourself in celestial elegance with the Crimson Galaxy Gown — a mesmerizing off-shoulder masterpiece that radiates passion and power. This deep red dress is a vision of swirling beadwork and sequins, intricately arranged in galactic patterns that mimic the motion of stars in a velvet sky. The semi-sheer panels add a sultry touch, while the structured bodice hugs the figure, offering both drama and grace. Ideal for a red carpet, black-tie affair, or any glamorous event where making a statement is a must, this gown is a cosmic celebration of style.', 29.99, 'partywear7.jpg', 20),
(8, 1, 'Midnight Black Elegance Gown', 'Step into timeless sophistication with the Midnight Elegance Gown — a captivating full-length black dress that seamlessly fuses glamour and grace. The bodice, adorned with shimmering black sequins, features long sheer sleeves that add a hint of mystery, while the scoop neckline offers a classic feminine touch. The waist is cinched to accentuate the figure, flowing effortlessly into a voluminous satin skirt that glides across the floor like liquid midnight. Perfect for galas, formal receptions, or upscale evening affairs, this gown is the epitome of refined allure.', 39.99, 'partywear8.jpg', 60),
(9, 2, 'Midnight Blossom Strapless Maxi Dress', 'Graceful and effortlessly romantic, this strapless floral maxi dress captures the charm of a starlit garden in full bloom. The deep navy base is adorned with a vibrant array of delicate florals, creating a stunning contrast that evokes elegance and femininity. Designed with a fitted bodice and flowing chiffon skirt, it flatters the silhouette while offering graceful movement. Ideal for summer soirées, garden weddings, or moonlit evenings, this dress combines comfort with timeless style.', 39.99, 'floraldress1.jpg', 30),
(10, 2, 'Lavender Bloom Chiffon Maxi Dress', 'Delicate and enchanting, this flowing lavender maxi dress is a dreamy choice for daytime parties or romantic evening events. Featuring a wrap-style bodice and long sheer sleeves, it beautifully flatters the figure while offering a graceful silhouette. The soft chiffon fabric is adorned with oversized floral and leaf prints in muted tones, giving it a fresh and feminine charm. A self-tie waist sash completes the look with a touch of elegance and versatility, perfect for twirling through any celebration.', 24.99, 'floraldress2.jpg', 20),
(11, 2, 'Rosabella Blossom Gown', 'The Rosabella Blossom Gown is a dreamy, floor-length couture dress designed in soft shades of pink with romantic floral appliqués. Crafted from layers of delicate tulle and organza, the gown features a fitted bodice with a flattering square neckline and short puff sleeves, enhancing its ethereal charm. The voluminous skirt cascades in flowing tiers adorned with intricate 3D flower details, creating a garden-fairy aesthetic. Perfect for spring garden parties, weddings, or fantasy-themed events, this gown embodies elegance, femininity, and the whimsical beauty of nature in full bloom.', 23.99, 'floraldress3.jpg', 30),
(12, 2, 'Vintage Rose Charm Dress', 'The Vintage Rose Charm Dress is a graceful, off-shoulder midi dress that embodies timeless romance and femininity. Made from sheer organza layered over a soft cream lining, this piece features a classic fit-and-flare silhouette adorned with a delicate pink rose print and soft green foliage. The off-the-shoulder ruffled neckline adds a flirty, vintage-inspired touch, while the tiered hem enhances the dress’s flowy elegance. Ideal for garden parties, bridal showers, or afternoon teas, this dress captures the essence of old-world charm with modern sophistication.', 29.99, 'floraldress4.jpg', 25),
(13, 2, 'Midnight Garden Elegance Gown', 'The Midnight Garden Elegance Gown is a sultry and sophisticated full-length dress that blends dark romanticism with natural beauty. Featuring a sleek black base adorned with soft blush and ivory floral prints, this gown creates a striking contrast that evokes a moonlit garden in bloom. The cold-shoulder design with delicate spaghetti straps and sheer flutter sleeves adds a touch of allure, while the subtle mermaid silhouette flatters the figure with graceful flow. Perfect for evening soirees, garden weddings, or black-tie events, this gown radiates elegance with a touch of enchantment.', 25.99, 'floraldress5.jpg', 35),
(14, 2, 'Crimson Cherry Blossom Noir', 'This stunning black floral dress features intricate pink flowers scattered across the fabric, creating a beautiful contrast of dark and bright. The black background provides a sophisticated and elegant backdrop for the vibrant pink blooms, which add a touch of femininity and playfulness to the overall design.', 39.99, 'floraldress6.jpg', 15),
(15, 2, 'Midnight Ashes Entwined with Blooms' , 'This stunning dress features a soft, greyish hue as its backdrop, adorned with intricate dark red flowers that add a touch of drama and elegance. The contrast between the muted grey and the bold, dark red blooms creates a striking visual effect, making the dress a standout piece.', 25.99, 'floraldress7.jpg', 40),
(16, 2, 'The Enchanting Garden of Pink and Red Roses', 'This vibrant dress features a stunning floral pattern with a mix of soft pinks, crisp whites, and bold reds. The multi-colored blooms create a playful and feminine look, perfect for a summer outing or special occasion. The dress bright and cheerful colors evoke a sense of joy and whimsy, making it a standout piece in any wardrobe.', 30.99, 'floraldress8.jpg', 2);





-- Insert Sample Address for testuser
INSERT INTO addresses (address_id, user_id, address_line1, address_line2, city, state, postal_code, country) VALUES
(NULL, (SELECT user_id FROM users WHERE username = 'testuser'), '123 B Main Boulevard', NULL, 'Lahore', 'Punjab', '12345', 'Pakistan');


-- Insert Sample Cart Item for testuser
INSERT INTO cart (cart_id, user_id, product_id, quantity) VALUES
(NULL, (SELECT user_id FROM users WHERE username = 'testuser'), (SELECT product_id FROM products WHERE name = 'Midnight Elegance Off-Shoulder Dress'), 1);

-- Insert Sample Wishlist Item for testuser
INSERT INTO wishlist (wishlist_id, user_id, product_id) VALUES
(NULL, (SELECT user_id FROM users WHERE username = 'testuser'), (SELECT product_id FROM products WHERE name = 'Midnight Elegance Off-Shoulder Dress'));

-- Clean up duplicate addresses (if any)
DELETE FROM addresses 
WHERE user_id = (SELECT user_id FROM users WHERE username = 'testuser') 
AND address_id NOT IN (
    SELECT address_id FROM (
        SELECT address_id FROM addresses 
        WHERE user_id = (SELECT user_id FROM users WHERE username = 'testuser') 
        ORDER BY created_at DESC 
        LIMIT 1
    ) AS sub
);

-- Verify addresses
SELECT * FROM addresses WHERE user_id = (SELECT user_id FROM users WHERE username = 'testuser');