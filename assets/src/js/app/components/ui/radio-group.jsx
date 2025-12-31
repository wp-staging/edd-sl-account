import * as React from 'react';
import { cn } from '../../lib/utils';

const RadioGroupContext = React.createContext({
	value: '',
	onChange: () => {},
	name: 'radio-group',
});

const RadioGroup = React.forwardRef(({ className, value, onChange, name = 'radio-group', children, ...props }, ref) => {
	return (
		<RadioGroupContext.Provider value={{ value, onChange, name }}>
			<div
				className={cn('grid gap-2', className)}
				role="radiogroup"
				{...props}
				ref={ref}
			>
				{children}
			</div>
		</RadioGroupContext.Provider>
	);
});
RadioGroup.displayName = 'RadioGroup';

const RadioGroupItem = React.forwardRef(({ className, value, id, ...props }, ref) => {
	const context = React.useContext(RadioGroupContext);
	const checked = context.value === value;
	const handleChange = (e) => {
		if (context.onChange) {
			context.onChange(e.target.value);
		}
	};

	return (
		<input
			type="radio"
			id={id}
			name={context.name}
			value={value}
			checked={checked}
			onChange={handleChange}
			className={cn(
				'aspect-square h-4 w-4 rounded-full border border-primary text-primary ring-offset-background focus:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50',
				className
			)}
			ref={ref}
			{...props}
		/>
	);
});
RadioGroupItem.displayName = 'RadioGroupItem';

const RadioGroupLabel = React.forwardRef(({ className, htmlFor, ...props }, ref) => {
	return (
		<label
			htmlFor={htmlFor}
			ref={ref}
			className={cn(
				'text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70',
				className
			)}
			{...props}
		/>
	);
});
RadioGroupLabel.displayName = 'RadioGroupLabel';

export { RadioGroup, RadioGroupItem, RadioGroupLabel };

