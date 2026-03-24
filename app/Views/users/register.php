<?php require APPROOT . '/Views/inc/header.php'; ?>
<div class="row">
    <div style="max-width: 500px; margin: 50px auto; padding: 0 15px;">
        <div class="card">
            <h2>Create Account</h2>
            <p>Please fill out this form to register with us</p>
            <form action="<?php echo BASE_URL; ?>/users/register" method="post">
                <div class="form-group">
                    <label for="name">Name: <sup>*</sup></label>
                    <input type="text" name="name"
                        class="form-control <?php echo (!empty($data['name_err'])) ? 'is-invalid' : ''; ?>"
                        value="<?php echo $data['name']; ?>">
                    <span class="invalid-feedback" style="color:red; font-size: 0.8em;">
                        <?php echo $data['name_err']; ?>
                    </span>
                </div>
                <div class="form-group">
                    <label for="email">Email: <sup>*</sup></label>
                    <input type="email" name="email"
                        class="form-control <?php echo (!empty($data['email_err'])) ? 'is-invalid' : ''; ?>"
                        value="<?php echo $data['email']; ?>">
                    <span class="invalid-feedback" style="color:red; font-size: 0.8em;">
                        <?php echo $data['email_err']; ?>
                    </span>
                </div>
                <div class="form-group">
                    <label for="password">Password: <sup>*</sup></label>
                    <input type="password" name="password"
                        class="form-control <?php echo (!empty($data['password_err'])) ? 'is-invalid' : ''; ?>"
                        value="<?php echo $data['password']; ?>">
                    <span class="invalid-feedback" style="color:red; font-size: 0.8em;">
                        <?php echo $data['password_err']; ?>
                    </span>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password: <sup>*</sup></label>
                    <input type="password" name="confirm_password"
                        class="form-control <?php echo (!empty($data['confirm_password_err'])) ? 'is-invalid' : ''; ?>"
                        value="<?php echo $data['confirm_password']; ?>">
                    <span class="invalid-feedback" style="color:red; font-size: 0.8em;">
                        <?php echo $data['confirm_password_err']; ?>
                    </span>
                </div>

                <div class="row" style="display: flex; gap: 10px; margin-top: 20px;">
                    <div class="col">
                        <input type="submit" value="Register" class="btn btn-primary btn-block">
                    </div>
                    <div class="col">
                        <a href="<?php echo BASE_URL; ?>/users/login" class="btn btn-light btn-block">Have an account?
                            Login</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<?php require APPROOT . '/Views/inc/footer.php'; ?>