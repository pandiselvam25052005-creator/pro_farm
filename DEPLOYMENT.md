# Railway Deployment Guide

## Prerequisites
1. GitHub account (already have code pushed)
2. Railway account (https://railway.app)
3. Git installed locally

## Step-by-Step Deployment

### 1. Push Code to GitHub
```bash
cd c:\xampp\htdocs\pro_farm
git init
git add .
git commit -m "Initial commit for Railway deployment"
git remote add origin https://github.com/pandiselvam25052005-creator/pro_farm.git
git push -u origin main
```

### 2. Create Railway Project
1. Go to https://railway.app
2. Click "New Project"
3. Select "Deploy from GitHub"
4. Authorize GitHub and select your **pro_farm** repository
5. Click "Deploy Now"

### 3. Configure Environment Variables in Railway
Once deployment starts, go to the Railway dashboard:

1. Click on your project
2. Go to **Variables** tab
3. Add the following variables (Railway will provide MySQL database URL):

```
DB_HOST=your-railway-mysql-host
DB_USER=your-railway-user
DB_PASS=your-railway-password
DB_NAME=farming_db
APP_ENV=production
APP_DEBUG=false
```

**Note:** If Railway provides a `DATABASE_URL` variable, format it as:
```
DATABASE_URL=mysql://username:password@host:port/database
```

### 4. Create Database and Import Schema
1. In Railway dashboard, check if MySQL plugin is added
2. If not, add **MySQL** plugin to your project
3. Once database is created:
   - Download MySQL client or use Railway's web terminal
   - Import your `database/db.sql` file:
   ```bash
   mysql -h [host] -u [user] -p[password] [database] < db.sql
   ```

### 5. Configure Custom Domain (Optional)
1. In Railway project settings
2. Go to **Settings** → **Domain**
3. Add your custom domain or use Railway's provided domain

## Key Configuration Files Created

- **Procfile** - Tells Railway how to start the PHP app
- **composer.json** - PHP dependencies for Railway
- **railway.json** - Railway-specific configuration
- **.env.example** - Environment variables template
- **.gitignore** - Files to exclude from Git
- **database/db.php** - Updated to use environment variables

## Important Notes

✅ **What was changed:**
- Database configuration now uses environment variables (for security)
- Added Procfile for proper PHP execution
- Created composer.json for dependency management
- Added configuration files for Railway platform

✅ **What to do before deploying:**
1. Create `.env` file locally (copy from `.env.example`)
2. Test locally to make sure everything works
3. Ensure `databse.text` has correct content (check for typos)
4. Remove sensitive data from code (hardcoded credentials)

⚠️ **Common Issues & Solutions:**

**Issue: "Connection refused"**
- Make sure DB_HOST, DB_USER, DB_PASS are set correctly in Railway Variables

**Issue: "Table doesn't exist"**
- Import the database schema: `database/db.sql`
- Ensure DB_NAME variable matches your database name

**Issue: "Blank page on Railway"**
- Check Railway logs: Dashboard → Logs tab
- Enable APP_DEBUG=true temporarily to see errors

## File Upload Directory
Make sure Railway file system permissions allow:
- `/uploads/` directory for images
- `/logs/` directory for log files

Create these directories in your Railway container or use Railway's persistent storage.

## Accessing Your App
Once deployed, your app will be available at:
```
https://your-project-name.up.railway.app
```

## Support
- Railway Docs: https://docs.railway.app
- Railway Support: https://railway.app/support
