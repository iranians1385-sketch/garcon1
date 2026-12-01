<!DOCTYPE html>
<html>
<head>
    <title>Test Menu Ingredients Connection</title>
</head>
<body>
    <h1>Test Menu Ingredients Connection</h1>

    @if(isset($post) && isset($menu))
        <div style="background: #dff0d8; padding: 15px; margin-bottom: 20px; border-radius: 4px;">
            <h3>Connection Successful!</h3>
            <p><strong>Restaurant ID:</strong> {{ $post->id }}</p>
            <p><strong>Restaurant Name:</strong> {{ $post->title }}</p>
            <p><strong>Menu ID:</strong> {{ $menu->id }}</p>
            <p><strong>Menu Name:</strong> {{ $menu->name }}</p>

            <h3>Available Ingredients:</h3>
            <ul>
                @foreach($ingredients as $ingredient)
                    <li>{{ $ingredient->name }} ({{ $ingredient->quantity }} {{ $ingredient->unit }})</li>
                @endforeach
            </ul>

            <h3>Current Menu Ingredients:</h3>
            <ul>
                @if($menu->ingredients->count() > 0)
                    @foreach($menu->ingredients as $menuIngredient)
                        <li>{{ $menuIngredient->name }} ({{ $menuIngredient->pivot->quantity_used }} {{ $menuIngredient->unit }})</li>
                    @endforeach
                @else
                    <li>No ingredients connected yet.</li>
                @endif
            </ul>
        </div>
    @else
        <div style="background: #f2dede; padding: 15px; margin-bottom: 20px; border-radius: 4px;">
            <h3>Connection Failed!</h3>
            <p>Could not load restaurant or menu information.</p>
        </div>
    @endif

    <div style="margin-top: 20px;">
        <a href="#" onclick="history.back()" style="background: #337ab7; color: white; padding: 10px 15px; text-decoration: none; border-radius: 4px;">Go Back</a>
    </div>
</body>
</html>
